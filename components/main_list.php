<main class="ml-0 flex min-w-0 flex-1 flex-col bg-gray-50 md:ml-0">
    <header class="flex items-start justify-between border-b border-gray-200 bg-white px-4 py-4 md:px-8">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900"><?php echo htmlspecialchars($currentList); ?></h1>
            <p class="mt-1 text-sm text-gray-500"><?php echo htmlspecialchars($todayLabel); ?> • <?php echo (int)$visibleCount; ?> tasks</p>
        </div>
        <button id="sidebarToggle" type="button" class="rounded-md border border-gray-200 p-2 text-gray-600 hover:bg-gray-100 md:hidden" aria-label="Open navigation">
            <span class="material-symbols-rounded">menu</span>
        </button>
    </header>

    <section class="flex min-h-0 flex-1 flex-col px-4 py-5 md:px-8">
        <form id="addTaskForm" class="mb-4 flex items-center gap-2 border-b border-gray-200 pb-4">
            <input id="currentListId" type="hidden" value="<?php echo $view === 'list' ? (int)$selectedListId : ''; ?>">
            <button type="submit" class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-blue-600 text-white hover:bg-blue-700" aria-label="Add task">
                <span class="material-symbols-rounded text-[18px]">add</span>
            </button>
            <input id="taskInput" type="text" class="h-10 flex-1 rounded-md border border-gray-300 bg-white px-3 text-sm text-gray-800 outline-none ring-blue-600 focus:ring-2" placeholder="Add a task">
        </form>

        <form method="get" class="mb-4 flex flex-wrap items-center gap-2 border-b border-gray-200 pb-4">
            <input type="hidden" name="view" value="<?php echo htmlspecialchars($view); ?>">
            <?php if ($view === 'list'): ?>
                <input type="hidden" name="list_id" value="<?php echo (int)$selectedListId; ?>">
            <?php endif; ?>
            <div class="flex min-w-[220px] flex-1 items-center gap-2 rounded-md border border-gray-300 bg-white px-2">
                <span class="material-symbols-rounded text-gray-500">search</span>
                <input type="text" name="q" value="<?php echo htmlspecialchars($searchQuery); ?>" class="h-9 w-full border-0 bg-transparent text-sm outline-none" placeholder="Search tasks">
            </div>
            <select name="status" class="h-9 rounded-md border border-gray-300 bg-white px-2 text-sm text-gray-700">
                <option value="all" <?php echo $statusFilter === 'all' ? 'selected' : ''; ?>>All</option>
                <option value="active" <?php echo $statusFilter === 'active' ? 'selected' : ''; ?>>Active</option>
                <option value="completed" <?php echo $statusFilter === 'completed' ? 'selected' : ''; ?>>Completed</option>
            </select>
            <select name="sort" class="h-9 rounded-md border border-gray-300 bg-white px-2 text-sm text-gray-700">
                <option value="due_asc" <?php echo $sortBy === 'due_asc' ? 'selected' : ''; ?>>Due date ↑</option>
                <option value="due_desc" <?php echo $sortBy === 'due_desc' ? 'selected' : ''; ?>>Due date ↓</option>
                <option value="newest" <?php echo $sortBy === 'newest' ? 'selected' : ''; ?>>Newest</option>
                <option value="oldest" <?php echo $sortBy === 'oldest' ? 'selected' : ''; ?>>Oldest</option>
                <option value="title" <?php echo $sortBy === 'title' ? 'selected' : ''; ?>>Title A-Z</option>
            </select>
            <button type="submit" class="h-9 rounded-md bg-blue-600 px-3 text-sm font-medium text-white hover:bg-blue-700">Apply</button>
            <button id="clearCompletedBtn" type="button" class="h-9 rounded-md border border-gray-300 px-3 text-sm text-gray-700 hover:bg-gray-100" <?php echo $completedVisibleCount > 0 ? '' : 'disabled'; ?>>
                Clear Completed
            </button>
        </form>

        <ul id="taskList" class="min-h-0 flex-1 overflow-y-auto bg-white">
            <?php if (!$tasks): ?>
                <li class="border-b border-gray-200 px-2 py-6 text-center text-sm text-gray-500">No tasks in this view.</li>
            <?php endif; ?>

            <?php foreach ($tasks as $task): ?>
                <?php
                    $dueDate = $task['due_date'] ?? null;
                    $dueLabel = $dueDate ? date('D, M j', strtotime($dueDate)) : 'No due date';
                    $reminderAt = $task['reminder_at'] ? date('Y-m-d\TH:i', strtotime($task['reminder_at'])) : '';
                ?>
                <li
                    class="task-row flex cursor-pointer items-center gap-3 border-b border-gray-200 px-2 py-3 hover:bg-gray-50"
                    data-task-id="<?php echo (int)$task['id']; ?>"
                    data-completed="<?php echo (int)$task['checked']; ?>"
                    data-important="<?php echo (int)$task['important']; ?>"
                    data-title="<?php echo htmlspecialchars($task['title']); ?>"
                    data-due-date="<?php echo htmlspecialchars($dueDate ?? ''); ?>"
                    data-due-label="<?php echo htmlspecialchars($dueLabel); ?>"
                    data-reminder-at="<?php echo htmlspecialchars($reminderAt); ?>"
                    data-notes="<?php echo htmlspecialchars($task['description'] ?? ''); ?>"
                >
                    <button type="button" class="js-check rounded-full p-0.5" aria-label="Toggle complete">
                        <span class="material-symbols-rounded js-check-icon <?php echo ((int)$task['checked'] === 1) ? 'text-blue-600' : 'text-gray-400'; ?>">
                            <?php echo ((int)$task['checked'] === 1) ? 'check_circle' : 'radio_button_unchecked'; ?>
                        </span>
                    </button>

                    <div class="min-w-0 flex-1">
                        <p class="js-task-title truncate text-sm <?php echo ((int)$task['checked'] === 1) ? 'text-gray-400 line-through' : 'text-gray-800'; ?>">
                            <?php echo htmlspecialchars($task['title']); ?>
                        </p>
                        <p class="js-due-label mt-1 text-xs text-gray-500"><?php echo htmlspecialchars($dueLabel); ?></p>
                    </div>

                    <button type="button" class="js-star task-star rounded p-1 transition-colors" aria-label="Toggle important">
                        <span class="material-symbols-rounded js-star-icon <?php echo ((int)$task['important'] === 1) ? 'text-blue-600' : 'text-gray-400'; ?>">
                            <?php echo ((int)$task['important'] === 1) ? 'star' : 'star_outline'; ?>
                        </span>
                    </button>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
</main>
