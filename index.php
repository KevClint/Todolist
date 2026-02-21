<?php
require __DIR__ . '/db_conn.php';
require __DIR__ . '/includes/auth.php';

auth_ensure_schema($conn);
$currentUser = auth_require_user();
$currentUserId = (int)$currentUser['id'];

$ownedTasksStmt = $conn->prepare("SELECT COUNT(*) FROM todos WHERE user_id = ?");
$ownedTasksStmt->execute([$currentUserId]);
$ownedTasks = (int)$ownedTasksStmt->fetchColumn();
if ($ownedTasks === 0) {
    $claimTasksStmt = $conn->prepare("UPDATE todos SET user_id = ? WHERE user_id IS NULL");
    $claimTasksStmt->execute([$currentUserId]);
}

$ownedListsStmt = $conn->prepare("SELECT COUNT(*) FROM lists WHERE user_id = ?");
$ownedListsStmt->execute([$currentUserId]);
$ownedLists = (int)$ownedListsStmt->fetchColumn();
if ($ownedLists === 0) {
    $claimListsStmt = $conn->prepare("UPDATE lists SET user_id = ? WHERE user_id IS NULL");
    $claimListsStmt->execute([$currentUserId]);
}

function ensureColumn(PDO $conn, string $column, string $definition): void
{
    $stmt = $conn->prepare("SHOW COLUMNS FROM todos LIKE ?");
    $stmt->execute([$column]);
    if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
        $conn->exec("ALTER TABLE todos ADD COLUMN {$column} {$definition}");
    }
}

$conn->exec("CREATE TABLE IF NOT EXISTS lists (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NULL DEFAULT NULL,
    name VARCHAR(120) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_lists_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

ensureColumn($conn, 'important', 'TINYINT(1) NOT NULL DEFAULT 0');
ensureColumn($conn, 'reminder_at', 'DATETIME NULL DEFAULT NULL');
ensureColumn($conn, 'list_id', 'INT UNSIGNED NULL DEFAULT NULL');
ensureColumn($conn, 'user_id', 'INT UNSIGNED NULL DEFAULT NULL');
$listUserStmt = $conn->prepare("SHOW COLUMNS FROM lists LIKE 'user_id'");
$listUserStmt->execute();
if (!$listUserStmt->fetch(PDO::FETCH_ASSOC)) {
    $conn->exec("ALTER TABLE lists ADD COLUMN user_id INT UNSIGNED NULL DEFAULT NULL");
}

$seedStmt = $conn->prepare("SELECT COUNT(*) FROM lists WHERE user_id = ?");
$seedStmt->execute([$currentUserId]);
if ((int)$seedStmt->fetchColumn() === 0) {
    $insertSeed = $conn->prepare("INSERT IGNORE INTO lists(user_id, name) VALUES (?, ?), (?, ?), (?, ?)");
    $insertSeed->execute([$currentUserId, 'Work', $currentUserId, 'Personal', $currentUserId, 'Errands']);
}

$view = $_GET['view'] ?? 'my-day';
$selectedListId = isset($_GET['list_id']) ? (int)$_GET['list_id'] : 0;
$searchQuery = trim($_GET['q'] ?? '');
$statusFilter = $_GET['status'] ?? 'all';
$sortBy = $_GET['sort'] ?? 'due_asc';
$allowedViews = ['my-day', 'important', 'planned', 'tasks', 'list'];
if (!in_array($view, $allowedViews, true)) {
    $view = 'my-day';
}
if (!in_array($statusFilter, ['all', 'active', 'completed'], true)) {
    $statusFilter = 'all';
}
if (!in_array($sortBy, ['due_asc', 'due_desc', 'newest', 'oldest', 'title'], true)) {
    $sortBy = 'due_asc';
}

$today = date('Y-m-d');
$viewTitleMap = [
    'my-day' => 'My Day',
    'important' => 'Important',
    'planned' => 'Planned',
    'tasks' => 'Tasks',
    'list' => 'List',
];
$currentList = $viewTitleMap[$view];
$todayLabel = date('l, F j');

$counts = [
    'my-day' => 0,
    'important' => 0,
    'planned' => 0,
    'tasks' => 0,
];

$countMyDay = $conn->prepare("SELECT COUNT(*) FROM todos WHERE user_id = ? AND DATE(COALESCE(due_date, date_time)) = CURDATE()");
$countMyDay->execute([$currentUserId]);
$counts['my-day'] = (int)$countMyDay->fetchColumn();

$countImportant = $conn->prepare("SELECT COUNT(*) FROM todos WHERE user_id = ? AND important = 1");
$countImportant->execute([$currentUserId]);
$counts['important'] = (int)$countImportant->fetchColumn();

$countPlanned = $conn->prepare("SELECT COUNT(*) FROM todos WHERE user_id = ? AND due_date IS NOT NULL");
$countPlanned->execute([$currentUserId]);
$counts['planned'] = (int)$countPlanned->fetchColumn();

$countTasks = $conn->prepare("SELECT COUNT(*) FROM todos WHERE user_id = ?");
$countTasks->execute([$currentUserId]);
$counts['tasks'] = (int)$countTasks->fetchColumn();

$customListsStmt = $conn->prepare("SELECT l.id, l.name, COUNT(t.id) AS task_count
    FROM lists l
    LEFT JOIN todos t ON t.list_id = l.id AND t.user_id = l.user_id
    WHERE l.user_id = ?
    GROUP BY l.id, l.name
    ORDER BY l.name ASC");
$customListsStmt->execute([$currentUserId]);
$customLists = [];
$listNameById = [];
while ($row = $customListsStmt->fetch(PDO::FETCH_ASSOC)) {
    $id = (int)$row['id'];
    $name = $row['name'];
    $customLists[] = [
        'id' => $id,
        'name' => $name,
        'count' => (int)$row['task_count'],
        'active' => $view === 'list' && $selectedListId === $id,
    ];
    $listNameById[$id] = $name;
}

$whereClauses = ['user_id = ?'];
$params = [$currentUserId];
if ($view === 'my-day') {
    $whereClauses[] = 'DATE(COALESCE(due_date, date_time)) = ?';
    $params[] = $today;
} elseif ($view === 'important') {
    $whereClauses[] = 'important = 1';
} elseif ($view === 'planned') {
    $whereClauses[] = 'due_date IS NOT NULL';
} elseif ($view === 'list') {
    if ($selectedListId > 0 && isset($listNameById[$selectedListId])) {
        $whereClauses[] = 'list_id = ?';
        $params[] = $selectedListId;
        $currentList = $listNameById[$selectedListId];
    } else {
        $view = 'tasks';
        $currentList = $viewTitleMap['tasks'];
    }
}

$whereSql = $whereClauses ? ('WHERE ' . implode(' AND ', $whereClauses)) : '';

$extraClauses = [];
if ($statusFilter === 'active') {
    $extraClauses[] = 'checked = 0';
} elseif ($statusFilter === 'completed') {
    $extraClauses[] = 'checked = 1';
}
if ($searchQuery !== '') {
    $extraClauses[] = 'title LIKE ?';
    $params[] = '%' . $searchQuery . '%';
}
if ($extraClauses) {
    $whereSql .= ($whereSql ? ' AND ' : 'WHERE ') . implode(' AND ', $extraClauses);
}

$orderSql = 'ORDER BY checked ASC, important DESC, due_date IS NULL ASC, due_date ASC, id DESC';
if ($sortBy === 'due_desc') {
    $orderSql = 'ORDER BY due_date IS NULL ASC, due_date DESC, id DESC';
} elseif ($sortBy === 'newest') {
    $orderSql = 'ORDER BY id DESC';
} elseif ($sortBy === 'oldest') {
    $orderSql = 'ORDER BY id ASC';
} elseif ($sortBy === 'title') {
    $orderSql = 'ORDER BY title ASC';
}

$sql = "SELECT id, title, description, date_time, due_date, reminder_at, checked, important, list_id
        FROM todos
        {$whereSql}
        {$orderSql}";
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);
$visibleCount = count($tasks);
$completedVisibleCount = 0;
foreach ($tasks as $taskRow) {
    if ((int)$taskRow['checked'] === 1) {
        $completedVisibleCount++;
    }
}

$navItems = [
    ['key' => 'my-day', 'icon' => 'wb_sunny', 'label' => 'My Day', 'count' => $counts['my-day']],
    ['key' => 'important', 'icon' => 'star', 'label' => 'Important', 'count' => $counts['important']],
    ['key' => 'planned', 'icon' => 'calendar_month', 'label' => 'Planned', 'count' => $counts['planned']],
    ['key' => 'tasks', 'icon' => 'task', 'label' => 'Tasks', 'count' => $counts['tasks']],
];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tasks</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0" />
    <style>
        :root { --brand-blue: #0078d7; }
        body { font-family: 'Inter', sans-serif; }
        .material-symbols-rounded { font-size: 20px; line-height: 1; vertical-align: middle; }
        .task-detail-open { transform: translateX(0); }
        .task-row:hover .task-star { color: #6b7280; }
    </style>
</head>
<body class="bg-gray-50 text-gray-900 antialiased">
    <div class="h-screen overflow-hidden">
        <div class="flex h-full">
            <?php include __DIR__ . '/components/sidebar.php'; ?>
            <?php include __DIR__ . '/components/main_list.php'; ?>
            <?php include __DIR__ . '/components/task_detail.php'; ?>
        </div>
    </div>

    <script>
        const sidebar = document.getElementById('leftSidebar');
        const sidebarBackdrop = document.getElementById('sidebarBackdrop');
        const sidebarToggle = document.getElementById('sidebarToggle');
        const detailPanel = document.getElementById('taskDetailPanel');
        const detailCloseButton = document.getElementById('detailClose');
        const taskList = document.getElementById('taskList');
        const addTaskForm = document.getElementById('addTaskForm');
        const addTaskInput = document.getElementById('taskInput');
        const detailSaveButton = document.getElementById('detailSave');
        const detailDeleteButton = document.getElementById('detailDelete');
        const detailTitleInput = document.getElementById('detailTitle');
        const detailDueInput = document.getElementById('detailDue');
        const detailReminderInput = document.getElementById('detailReminder');
        const detailNotesInput = document.getElementById('detailNotes');
        const addListButton = document.getElementById('addListButton');
        const currentListIdInput = document.getElementById('currentListId');
        const clearCompletedBtn = document.getElementById('clearCompletedBtn');
        const currentView = <?php echo json_encode($view); ?>;
        const currentListId = <?php echo json_encode($selectedListId); ?>;
        const currentSearch = <?php echo json_encode($searchQuery); ?>;

        let selectedTaskRow = null;

        function setDetailEnabled(enabled) {
            detailSaveButton.disabled = !enabled;
            detailDeleteButton.disabled = !enabled;
        }

        function resetDetailForm() {
            detailTitleInput.value = '';
            detailDueInput.value = '';
            detailReminderInput.value = '';
            detailNotesInput.value = '';
            setDetailEnabled(false);
        }

        function setTaskComplete(row, complete) {
            const checkIcon = row.querySelector('.js-check-icon');
            const title = row.querySelector('.js-task-title');
            row.dataset.completed = complete ? '1' : '0';
            checkIcon.textContent = complete ? 'check_circle' : 'radio_button_unchecked';
            checkIcon.classList.toggle('text-blue-600', complete);
            checkIcon.classList.toggle('text-gray-400', !complete);
            title.classList.toggle('line-through', complete);
            title.classList.toggle('text-gray-400', complete);
        }

        function setTaskImportant(row, important) {
            const star = row.querySelector('.js-star-icon');
            row.dataset.important = important ? '1' : '0';
            star.textContent = important ? 'star' : 'star_outline';
            star.classList.toggle('text-blue-600', important);
            star.classList.toggle('text-gray-400', !important);
        }

        function updateTaskDueLabel(row) {
            const dueLabel = row.querySelector('.js-due-label');
            dueLabel.textContent = row.dataset.dueLabel || 'No due date';
        }

        function openTaskDetail(row) {
            selectedTaskRow = row;
            detailTitleInput.value = row.dataset.title || '';
            detailDueInput.value = row.dataset.dueDate || '';
            detailReminderInput.value = row.dataset.reminderAt || '';
            detailNotesInput.value = row.dataset.notes || '';
            setDetailEnabled(true);
            detailPanel.classList.remove('translate-x-full');
            detailPanel.classList.add('task-detail-open');
        }

        function closeTaskDetail() {
            selectedTaskRow = null;
            resetDetailForm();
            detailPanel.classList.add('translate-x-full');
            detailPanel.classList.remove('task-detail-open');
        }

        async function postForm(url, payload) {
            const response = await fetch(url, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: new URLSearchParams(payload)
            });
            const data = await response.json();
            if (!data.ok) {
                throw new Error(data.message || 'Request failed');
            }
            return data;
        }

        function bindTaskRow(row) {
            row.addEventListener('click', function () {
                openTaskDetail(row);
            });

            const checkBtn = row.querySelector('.js-check');
            checkBtn.addEventListener('click', async function (event) {
                event.stopPropagation();
                const taskId = row.dataset.taskId;
                const desired = row.dataset.completed !== '1' ? '1' : '0';

                try {
                    const data = await postForm('app/check.php', { id: taskId, checked: desired });
                    setTaskComplete(row, data.checked === 1);
                } catch (error) {
                    console.error(error);
                }
            });

            const starBtn = row.querySelector('.js-star');
            starBtn.addEventListener('click', async function (event) {
                event.stopPropagation();
                const taskId = row.dataset.taskId;
                const desired = row.dataset.important !== '1' ? '1' : '0';

                try {
                    const data = await postForm('app/important.php', { id: taskId, important: desired });
                    setTaskImportant(row, data.important === 1);
                } catch (error) {
                    console.error(error);
                }
            });
        }

        document.querySelectorAll('.task-row').forEach(bindTaskRow);
        resetDetailForm();

        detailCloseButton.addEventListener('click', closeTaskDetail);

        sidebarToggle.addEventListener('click', function () {
            sidebar.classList.toggle('-translate-x-full');
            sidebarBackdrop.classList.toggle('hidden');
        });

        sidebarBackdrop.addEventListener('click', function () {
            sidebar.classList.add('-translate-x-full');
            sidebarBackdrop.classList.add('hidden');
        });

        addTaskForm.addEventListener('submit', async function (event) {
            event.preventDefault();
            const title = addTaskInput.value.trim();
            if (!title) {
                return;
            }

            try {
                const data = await postForm('app/add.php', {
                    title: title,
                    priority: 'normal',
                    list_id: currentListIdInput ? currentListIdInput.value : ''
                });
                const task = data.task;
                const item = document.createElement('li');
                item.className = 'task-row flex cursor-pointer items-center gap-3 border-b border-gray-200 px-2 py-3 hover:bg-gray-50';
                item.dataset.taskId = String(task.id);
                item.dataset.completed = '0';
                item.dataset.important = '0';
                item.dataset.title = task.title;
                item.dataset.dueDate = '';
                item.dataset.dueLabel = 'No due date';
                item.dataset.reminderAt = '';
                item.dataset.notes = '';
                item.innerHTML = `
                    <button type="button" class="js-check rounded-full p-0.5" aria-label="Toggle Complete">
                        <span class="material-symbols-rounded js-check-icon text-gray-400">radio_button_unchecked</span>
                    </button>
                    <div class="min-w-0 flex-1">
                        <p class="js-task-title truncate text-sm text-gray-800"></p>
                        <p class="js-due-label mt-1 text-xs text-gray-500">No due date</p>
                    </div>
                    <button type="button" class="js-star task-star rounded p-1 transition-colors" aria-label="Toggle Important">
                        <span class="material-symbols-rounded js-star-icon text-gray-400">star_outline</span>
                    </button>
                `;
                item.querySelector('.js-task-title').textContent = task.title;

                taskList.prepend(item);
                bindTaskRow(item);
                addTaskInput.value = '';
            } catch (error) {
                console.error(error);
            }
        });

        if (addListButton) {
            addListButton.addEventListener('click', async function () {
                const name = window.prompt('New list name');
                if (!name || !name.trim()) {
                    return;
                }

                try {
                    const data = await postForm('app/add_list.php', { name: name.trim() });
                    window.location.href = `?view=list&list_id=${encodeURIComponent(data.list.id)}`;
                } catch (error) {
                    console.error(error);
                    window.alert(error.message || 'Could not create list.');
                }
            });
        }

        if (clearCompletedBtn) {
            clearCompletedBtn.addEventListener('click', async function () {
                try {
                    clearCompletedBtn.disabled = true;
                    await postForm('app/clear_completed.php', {
                        view: currentView,
                        list_id: currentListId,
                        q: currentSearch
                    });
                    window.location.reload();
                } catch (error) {
                    console.error(error);
                    clearCompletedBtn.disabled = false;
                }
            });
        }

        detailSaveButton.addEventListener('click', async function () {
            if (!selectedTaskRow) {
                return;
            }

            const payload = {
                id: selectedTaskRow.dataset.taskId,
                title: detailTitleInput.value.trim(),
                due_date: detailDueInput.value,
                reminder_at: detailReminderInput.value,
                description: detailNotesInput.value
            };

            try {
                const data = await postForm('app/update_task.php', payload);
                selectedTaskRow.dataset.title = data.task.title;
                selectedTaskRow.dataset.dueDate = data.task.due_date || '';
                selectedTaskRow.dataset.dueLabel = data.task.due_label;
                selectedTaskRow.dataset.reminderAt = data.task.reminder_at || '';
                selectedTaskRow.dataset.notes = data.task.description || '';
                selectedTaskRow.querySelector('.js-task-title').textContent = data.task.title;
                updateTaskDueLabel(selectedTaskRow);
                closeTaskDetail();
            } catch (error) {
                console.error(error);
            }
        });

        detailDeleteButton.addEventListener('click', async function () {
            if (!selectedTaskRow) {
                return;
            }

            try {
                await postForm('app/remove.php', { id: selectedTaskRow.dataset.taskId });
                selectedTaskRow.remove();
                closeTaskDetail();
            } catch (error) {
                console.error(error);
            }
        });
    </script>
</body>
</html>
