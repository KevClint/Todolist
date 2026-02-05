<?php 
require 'db_conn.php';

// Get filter from URL
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Base query
$baseQuery = "SELECT * FROM todos";
$countQuery = "SELECT COUNT(*) as count FROM todos";
$params = [];

// Apply filters
if($filter !== 'all'){
    $today = date('Y-m-d');
    
    switch($filter){
        case 'today':
            $baseQuery .= " WHERE DATE(due_date) = ? AND checked = 0";
            $countQuery .= " WHERE DATE(due_date) = ? AND checked = 0";
            $params = [$today];
            break;
        case 'upcoming':
            $baseQuery .= " WHERE due_date > ? AND checked = 0";
            $countQuery .= " WHERE due_date > ? AND checked = 0";
            $params = [$today];
            break;
        case 'overdue':
            $baseQuery .= " WHERE due_date < ? AND checked = 0";
            $countQuery .= " WHERE due_date < ? AND checked = 0";
            $params = [$today];
            break;
        case 'completed':
            $baseQuery .= " WHERE checked = 1";
            $countQuery .= " WHERE checked = 1";
            break;
    }
}

// Apply search
if(!empty($search)){
    if(count($params) > 0){
        $baseQuery .= " AND title LIKE ?";
        $countQuery .= " AND title LIKE ?";
    } else {
        $baseQuery .= " WHERE title LIKE ?";
        $countQuery .= " WHERE title LIKE ?";
    }
    $params[] = "%".$search."%";
}

// Add ordering
$baseQuery .= " ORDER BY checked ASC, due_date ASC, id DESC";

// Execute queries
$stmt = $conn->prepare($baseQuery);
$stmt->execute($params);
$todos = $stmt;

$countStmt = $conn->prepare($countQuery);
$countStmt->execute($params);
$taskCount = $countStmt->fetch(PDO::FETCH_ASSOC)['count'];

// Get all counts for sidebar
$todayCount = $conn->query("SELECT COUNT(*) as count FROM todos WHERE DATE(due_date) = '".date('Y-m-d')."' AND checked = 0")->fetch(PDO::FETCH_ASSOC)['count'];
$upcomingCount = $conn->query("SELECT COUNT(*) as count FROM todos WHERE due_date > '".date('Y-m-d')."' AND checked = 0")->fetch(PDO::FETCH_ASSOC)['count'];
$overdueCount = $conn->query("SELECT COUNT(*) as count FROM todos WHERE due_date < '".date('Y-m-d')."' AND checked = 0")->fetch(PDO::FETCH_ASSOC)['count'];
$completedCount = $conn->query("SELECT COUNT(*) as count FROM todos WHERE checked = 1")->fetch(PDO::FETCH_ASSOC)['count'];
$allCount = $conn->query("SELECT COUNT(*) as count FROM todos")->fetch(PDO::FETCH_ASSOC)['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>My Tasks - To-Do List</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <!-- Sidebar -->
        <div class="sidebar">
            <h2>📋 My Tasks</h2>
            
            <div class="sidebar-section">
                <div class="sidebar-section-title">Views</div>
                <a href="index.php?filter=all" class="sidebar-item <?php echo $filter === 'all' ? 'active' : ''; ?>">
                    <span class="sidebar-item-icon">📄</span>
                    <span>All Tasks</span>
                    <span class="sidebar-item-count"><?php echo $allCount; ?></span>
                </a>
                <a href="index.php?filter=today" class="sidebar-item <?php echo $filter === 'today' ? 'active' : ''; ?>">
                    <span class="sidebar-item-icon">🌅</span>
                    <span>Today</span>
                    <span class="sidebar-item-count"><?php echo $todayCount; ?></span>
                </a>
                <a href="index.php?filter=upcoming" class="sidebar-item <?php echo $filter === 'upcoming' ? 'active' : ''; ?>">
                    <span class="sidebar-item-icon">📅</span>
                    <span>Upcoming</span>
                    <span class="sidebar-item-count"><?php echo $upcomingCount; ?></span>
                </a>
                <a href="index.php?filter=overdue" class="sidebar-item <?php echo $filter === 'overdue' ? 'active' : ''; ?>">
                    <span class="sidebar-item-icon">⚠️</span>
                    <span>Overdue</span>
                    <span class="sidebar-item-count"><?php echo $overdueCount; ?></span>
                </a>
                <a href="index.php?filter=completed" class="sidebar-item <?php echo $filter === 'completed' ? 'active' : ''; ?>">
                    <span class="sidebar-item-icon">✅</span>
                    <span>Completed</span>
                    <span class="sidebar-item-count"><?php echo $completedCount; ?></span>
                </a>
            </div>

            <div class="sidebar-section">
                <div class="sidebar-section-title">Statistics</div>
                <div class="stats-grid">
                    <div class="stat-card">
                        <span class="stat-card-value"><?php echo $allCount - $completedCount; ?></span>
                        <span class="stat-card-label">Active</span>
                    </div>
                    <div class="stat-card">
                        <span class="stat-card-value"><?php echo $completedCount; ?></span>
                        <span class="stat-card-label">Done</span>
                    </div>
                    <div class="stat-card">
                        <span class="stat-card-value"><?php echo round(($completedCount / max($allCount, 1)) * 100); ?>%</span>
                        <span class="stat-card-label">Progress</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="main-section">
                <div class="header">
                    <h1><?php 
                        switch($filter){
                            case 'today': echo '🌅 Today'; break;
                            case 'upcoming': echo '📅 Upcoming'; break;
                            case 'overdue': echo '⚠️ Overdue'; break;
                            case 'completed': echo '✅ Completed'; break;
                            default: echo '✓ My Tasks'; break;
                        }
                    ?></h1>
                    <p><?php echo $taskCount; ?> task<?php echo $taskCount !== 1 ? 's' : ''; ?></p>
                </div>

                <div class="add-section">
                    <form action="app/add.php" method="POST" autocomplete="off">
                        <?php if(isset($_GET['mess']) && $_GET['mess'] == 'error'){ ?>
                            <input type="text" 
                                 name="title" 
                                 style="border-color: #ff6666"
                                 placeholder="Task name required..." />
                        <?php } else { ?>
                            <input type="text" 
                                 name="title" 
                                 placeholder="Add a new task..." />
                        <?php } ?>
                        <select name="priority" style="height: 44px; border: 1px solid #d0d0d0; border-radius: 6px; padding: 0 10px; font-size: 14px;">
                            <option value="low">Low</option>
                            <option value="normal" selected>Normal</option>
                            <option value="high">High</option>
                        </select>
                        <input type="date" name="due_date" style="height: 44px; border: 1px solid #d0d0d0; border-radius: 6px; padding: 0 10px; font-size: 14px;">
                        <button type="submit">Add &nbsp; <span>+</span></button>
                    </form>
                </div>

                <div class="filter-bar">
                    <form method="GET" style="display: flex; gap: 15px; width: 100%; flex-wrap: wrap;">
                        <input type="hidden" name="filter" value="<?php echo htmlspecialchars($filter); ?>">
                        <div class="filter-group">
                            <input type="text" class="search-box" name="search" placeholder="Search tasks..." value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <button type="submit" style="height: 32px; padding: 0 15px; background: #0078d4; color: #fff; border: none; border-radius: 4px; cursor: pointer; font-size: 13px;">Search</button>
                        <?php if(!empty($search)): ?>
                            <a href="index.php?filter=<?php echo htmlspecialchars($filter); ?>" style="height: 32px; padding: 0 15px; background: #e7e6e6; color: #333; border: none; border-radius: 4px; cursor: pointer; font-size: 13px; text-decoration: none; display: flex; align-items: center;">Clear</a>
                        <?php endif; ?>
                    </form>
                </div>

                <div class="show-todo-section">
                    <?php if($taskCount <= 0){ ?>
                        <div class="todo-item" style="justify-content: center; align-items: center; flex-direction: column; border-bottom: none; padding: 0; min-height: 350px;">
                            <div class="empty">
                                <p style="font-size: 48px; margin-bottom: 15px; margin: 0;">📋</p>
                                <p>No tasks found. <?php echo !empty($search) ? 'Try a different search.' : 'Add one to get started!'; ?></p>
                            </div>
                        </div>
                    <?php } ?>

                    <?php 
                    while($todo = $todos->fetch(PDO::FETCH_ASSOC)) { 
                        $dueDateDisplay = '';
                        if(isset($todo['due_date']) && $todo['due_date']){
                            $dueDate = new DateTime($todo['due_date']);
                            $today = new DateTime();
                            $interval = $dueDate->diff($today);
                            
                            if($dueDate->format('Y-m-d') === $today->format('Y-m-d')){
                                $dueDateDisplay = 'Today';
                            } elseif($dueDate > $today){
                                $dueDateDisplay = 'Due ' . $dueDate->format('M d');
                            } else {
                                $dueDateDisplay = 'Overdue';
                            }
                        }
                    ?>
                        <div class="todo-item <?php echo $todo['checked'] ? 'completed' : ''; ?>">
                            <input type="checkbox"
                                   class="check-box"
                                   data-todo-id="<?php echo $todo['id']; ?>"
                                   <?php echo $todo['checked'] ? 'checked' : ''; ?> />
                            <div class="todo-content">
                                <h2><?php echo htmlspecialchars($todo['title']); ?></h2>
                                <div class="todo-meta">
                                    <span class="todo-date">📅 <?php echo $todo['date_time'] ? date('M d, g:i A', strtotime($todo['date_time'])) : ''; ?></span>
                                    <?php if($dueDateDisplay): ?>
                                        <span class="todo-date">⏰ <?php echo $dueDateDisplay; ?></span>
                                    <?php endif; ?>
                                    <span class="todo-priority priority-<?php echo htmlspecialchars($todo['priority'] ?? 'normal'); ?>">
                                        <?php echo ucfirst(htmlspecialchars($todo['priority'] ?? 'normal')); ?> Priority
                                    </span>
                                </div>
                            </div>
                            <button class="remove-to-do" id="<?php echo $todo['id']; ?>">✕</button>
                        </div>
                    <?php } ?>
                </div>
            </div>
        </div>
    </div>

    <script src="js/jquery-3.2.1.min.js"></script>

    <script>
        $(document).ready(function(){
            $('.remove-to-do').click(function(){
                const id = $(this).attr('id');
                const item = $(this).closest('.todo-item');
                
                $.post("app/remove.php", 
                      {
                          id: id
                      },
                      (data) => {
                         if(data){
                             item.fadeOut(300, function(){
                                 $(this).remove();
                                 location.reload();
                             });
                         }
                      }
                );
            });

            $(".check-box").click(function(e){
                const id = $(this).attr('data-todo-id');
                const item = $(this).closest('.todo-item');
                
                $.post('app/check.php', 
                      {
                          id: id
                      },
                      (data) => {
                          if(data != 'error'){
                              if(data === '1'){
                                  item.removeClass('completed');
                              }else {
                                  item.addClass('completed');
                              }
                              location.reload();
                          }
                      }
                );
            });
        });
    </script>
</body>
</html>