<?php
session_start();

// Check if logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

// Check if admin - redirect to admin panel
if ($_SESSION['role'] == 'admin') {
    header('Location: admin.php');
    exit();
}

require_once 'api/config.php';

// Get user data
$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$fullname = $_SESSION['full_name'];

// Get worker_id
$query = "SELECT id FROM workers WHERE user_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$worker_result = $stmt->get_result()->fetch_assoc();

if (!$worker_result) {
    die("Worker record not found. Please contact administrator.");
}

$worker_id = $worker_result['id'];
$_SESSION['worker_id'] = $worker_id;

// Get today's attendance
$query = "SELECT * FROM attendance WHERE worker_id = ? AND date = CURDATE()";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $worker_id);
$stmt->execute();
$todayAttendance = $stmt->get_result()->fetch_assoc();

// Get attendance history
$query = "SELECT * FROM attendance WHERE worker_id = ? ORDER BY date DESC LIMIT 30";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $worker_id);
$stmt->execute();
$attendanceHistory = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get assigned projects
$query = "SELECT p.* FROM projects p 
          JOIN project_workers pw ON p.id = pw.project_id 
          WHERE pw.worker_id = ? AND p.status IN ('ongoing', 'planning')";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $worker_id);
$stmt->execute();
$projects = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// 🔥 Get assigned tasks
$query = "SELECT t.*, p.project_name 
          FROM tasks t 
          LEFT JOIN projects p ON t.project_id = p.id 
          WHERE t.assigned_to = ? 
          ORDER BY 
            CASE 
              WHEN t.status = 'in_progress' THEN 1
              WHEN t.status = 'pending' THEN 2
              WHEN t.status = 'blocked' THEN 3
              WHEN t.status = 'completed' THEN 4
            END,
            t.due_date ASC";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $worker_id);
$stmt->execute();
$tasks = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get salary records
$query = "SELECT * FROM salary WHERE worker_id = ? ORDER BY month DESC LIMIT 12";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $worker_id);
$stmt->execute();
$salaries = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Monthly stats
$month = date('Y-m');
$query = "SELECT 
          COUNT(*) as total_days,
          SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days,
          SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_days,
          SUM(working_hours) as total_hours
          FROM attendance 
          WHERE worker_id = ? AND DATE_FORMAT(date, '%Y-%m') = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("is", $worker_id, $month);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();

$currentPage = $_GET['page'] ?? 'dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Worker Dashboard - Umair Electrical Services</title>
    <link rel="stylesheet" href="css/style.css">
   <script src="js/app.js"></script>
    <style>
        .attendance-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
            margin-bottom: 30px;
        }

        .attendance-card h3 {
            margin: 0 0 20px 0;
            font-size: 24px;
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .check-btn {
            width: 100%;
            padding: 18px;
            font-size: 18px;
            font-weight: 700;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s;
            margin-bottom: 20px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .check-in-btn {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
        }

        .check-in-btn:hover:not(:disabled) {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(16, 185, 129, 0.4);
        }

        .check-out-btn {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
        }

        .check-out-btn:hover:not(:disabled) {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(239, 68, 68, 0.4);
        }

        .check-btn:disabled {
            background: #6b7280;
            cursor: not-allowed;
            transform: none;
            opacity: 0.7;
        }

        .time-display {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            background: rgba(255, 255, 255, 0.1);
            padding: 20px;
            border-radius: 10px;
        }

        .time-item {
            text-align: center;
        }

        .time-item label {
            display: block;
            font-size: 12px;
            opacity: 0.8;
            margin-bottom: 5px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .time-item .time-value {
            font-size: 24px;
            font-weight: 700;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 14px;
        }

        .status-badge.present {
            background: rgba(16, 185, 129, 0.2);
            color: #10b981;
        }

        .status-badge.not-started {
            background: rgba(239, 68, 68, 0.2);
            color: #ef4444;
        }

        .status-badge.completed {
            background: rgba(59, 130, 246, 0.2);
            color: #3b82f6;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        .live-timer {
            animation: pulse 2s infinite;
        }

        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 25px;
            border-radius: 10px;
            color: white;
            font-weight: 600;
            z-index: 2000;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
            animation: slideInRight 0.3s;
        }

        .notification.success {
            background: linear-gradient(135deg, #10b981, #059669);
        }

        .notification.error {
            background: linear-gradient(135deg, #ef4444, #dc2626);
        }

        @keyframes slideInRight {
            from { transform: translateX(400px); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        .task-status-select {
            padding: 6px 10px;
            border-radius: 5px;
            border: 2px solid #e5e7eb;
            font-size: 13px;
            cursor: pointer;
        }

        .task-progress-slider {
            width: 100px;
            cursor: pointer;
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }

        .modal-content {
            background-color: #fff;
            margin: 5% auto;
            padding: 0;
            border-radius: 12px;
            width: 90%;
            max-width: 600px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
            max-height: 85vh;
            overflow-y: auto;
        }

        .modal-header {
            padding: 20px 25px;
            background: linear-gradient(135deg, #0066ff, #00ccff);
            color: white;
            border-radius: 12px 12px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .modal-header h2 {
            margin: 0;
            font-size: 20px;
        }

        .close {
            color: white;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }

        .modal-body {
            padding: 25px;
        }
    </style>
</head>
<body class="dashboard">

    <div class="dashboard-container">
        <!-- SIDEBAR -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="sidebar-logo">⚡</div>
                <div class="sidebar-title">
                    <h2>Umair</h2>
                    <p>Electrical Services</p>
                </div>
            </div>

            <nav class="sidebar-nav">
                <a href="?page=dashboard" class="nav-item <?php echo $currentPage == 'dashboard' ? 'active' : ''; ?>">
                    <span class="nav-icon">📊</span>
                    <span>Dashboard</span>
                </a>
                <a href="?page=attendance" class="nav-item <?php echo $currentPage == 'attendance' ? 'active' : ''; ?>">
                    <span class="nav-icon">📅</span>
                    <span>Attendance</span>
                </a>
                <a href="?page=projects" class="nav-item <?php echo $currentPage == 'projects' ? 'active' : ''; ?>">
                    <span class="nav-icon">💼</span>
                    <span>Projects</span>
                </a>
                <a href="?page=tasks" class="nav-item <?php echo $currentPage == 'tasks' ? 'active' : ''; ?>">
                    <span class="nav-icon">✅</span>
                    <span>Tasks</span>
                </a>
                <a href="?page=salary" class="nav-item <?php echo $currentPage == 'salary' ? 'active' : ''; ?>">
                    <span class="nav-icon">💰</span>
                    <span>Salary</span>
                </a>
                <a href="?page=profile" class="nav-item <?php echo $currentPage == 'profile' ? 'active' : ''; ?>">
                    <span class="nav-icon">👤</span>
                    <span>Profile</span>
                </a>
            </nav>

            <hr style="border: none; border-top: 1px solid rgba(255,255,255,0.1); margin: 20px 0;">

            <button class="nav-item" onclick="logout()">
                <span class="nav-icon">🚪</span>
                <span>Logout</span>
            </button>
        </aside>

        <!-- MAIN AREA -->
        <div style="flex: 1;">
            <!-- TOPBAR -->
            <div class="topbar">
                <div class="topbar-title">
                    <h1>Welcome, <?php echo htmlspecialchars($fullname); ?>! 👋</h1>
                </div>
                <div class="topbar-actions">
                    <div class="notification-bell">
                        🔔
                        <span class="notification-badge"><?php echo count(array_filter($tasks, fn($t) => $t['status'] == 'pending')); ?></span>
                    </div>
                    <div class="user-profile">
                        <div class="profile-avatar"><?php echo strtoupper(substr($fullname, 0, 1)); ?></div>
                        <div class="user-info">
                            <p class="name"><?php echo htmlspecialchars($fullname); ?></p>
                            <p class="role">Worker</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- MAIN CONTENT -->
            <div class="main-content">
                <section class="content-area">
                    
                    <!-- DASHBOARD PAGE -->
                    <?php if($currentPage == 'dashboard'): ?>
                    <h2 style="margin-bottom: 20px; font-size: 22px; color: #1f2937;">📊 Dashboard Overview</h2>
                    
                    <!-- Attendance Card -->
                    <div class="attendance-card">
                        <h3>
                            🕐 Today's Attendance
                            <?php if($todayAttendance): ?>
                                <?php if($todayAttendance['check_out_time']): ?>
                                    <span class="status-badge completed">✓ Work Completed</span>
                                <?php else: ?>
                                    <span class="status-badge present live-timer">● Working Now</span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="status-badge not-started">○ Not Started</span>
                            <?php endif; ?>
                        </h3>

                        <?php if(!$todayAttendance): ?>
                            <button class="check-btn check-in-btn" id="checkInBtn" onclick="handleCheckIn()">
                                🟢 CHECK IN - START WORK
                            </button>
                        <?php elseif(!$todayAttendance['check_out_time']): ?>
                            <button class="check-btn check-out-btn" id="checkOutBtn" onclick="handleCheckOut()">
                                🔴 CHECK OUT - END WORK
                            </button>
                        <?php else: ?>
                            <button class="check-btn" disabled>
                                ✅ ATTENDANCE COMPLETE
                            </button>
                        <?php endif; ?>

                        <div class="time-display">
                            <div class="time-item">
                                <label>Check In</label>
                                <div class="time-value" id="checkInTime">
                                    <?php echo $todayAttendance ? date('h:i A', strtotime($todayAttendance['check_in_time'])) : '--:--'; ?>
                                </div>
                            </div>
                            <div class="time-item">
                                <label>Check Out</label>
                                <div class="time-value" id="checkOutTime">
                                    <?php echo ($todayAttendance && $todayAttendance['check_out_time']) ? date('h:i A', strtotime($todayAttendance['check_out_time'])) : '--:--'; ?>
                                </div>
                            </div>
                            <div class="time-item">
                                <label>Working Hours</label>
                                <div class="time-value" id="workingHours">
                                    <?php 
                                    if($todayAttendance && $todayAttendance['working_hours']) {
                                        echo number_format($todayAttendance['working_hours'], 1) . 'h';
                                    } else if($todayAttendance && !$todayAttendance['check_out_time']) {
                                        $checkIn = strtotime($todayAttendance['check_in_time']);
                                        $now = time();
                                        $hours = ($now - $checkIn) / 3600;
                                        echo '<span class="live-timer">' . number_format($hours, 1) . 'h</span>';
                                    } else {
                                        echo '--';
                                    }
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Stats Grid -->
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-label">This Month</div>
                            <div class="stat-value"><?php echo $stats['present_days'] ?? 0; ?> Days</div>
                            <div class="stat-change">Present</div>
                        </div>

                        <div class="stat-card">
                            <div class="stat-label">Total Hours</div>
                            <div class="stat-value"><?php echo number_format($stats['total_hours'] ?? 0, 1); ?>h</div>
                            <div class="stat-change">This Month</div>
                        </div>

                        <div class="stat-card">
                            <div class="stat-label">My Tasks</div>
                            <div class="stat-value"><?php echo count($tasks); ?></div>
                            <div class="stat-change">
                                <?php echo count(array_filter($tasks, fn($t) => $t['status'] == 'completed')); ?> Completed
                            </div>
                        </div>

                        <div class="stat-card">
                            <div class="stat-label">Active Projects</div>
                            <div class="stat-value"><?php echo count($projects); ?></div>
                            <div class="stat-change">Assigned</div>
                        </div>
                    </div>

                    <!-- Active Projects -->
                    <div style="margin-top: 30px;">
                        <h3 style="margin-bottom: 15px; font-size: 18px;">💼 Active Projects</h3>
                        <div class="stats-grid">
                            <?php if(count($projects) > 0): ?>
                                <?php foreach($projects as $project): ?>
                                <div class="stat-card">
                                    <div class="stat-label"><?php echo htmlspecialchars($project['project_name']); ?></div>
                                    <div style="font-size: 14px; color: #6b7280; margin: 10px 0;">
                                        Client: <?php echo htmlspecialchars($project['client_name']); ?>
                                    </div>
                                    <div style="margin-top: 15px;">
                                        <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                                            <span style="font-size: 13px;">Progress</span>
                                            <strong><?php echo $project['progress']; ?>%</strong>
                                        </div>
                                        <div style="background: #e5e7eb; height: 8px; border-radius: 10px; overflow: hidden;">
                                            <div style="background: linear-gradient(90deg, #0066ff, #00ccff); height: 100%; width: <?php echo $project['progress']; ?>%;"></div>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div style="padding: 40px; text-align: center; color: #6b7280;">
                                    <p>No projects assigned yet</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- ATTENDANCE PAGE -->
                    <?php if($currentPage == 'attendance'): ?>
                    <h2 style="margin-bottom: 20px; font-size: 22px; color: #1f2937;">📅 Attendance History</h2>
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Check In</th>
                                <th>Check Out</th>
                                <th>Hours</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(count($attendanceHistory) > 0): ?>
                                <?php foreach($attendanceHistory as $record): ?>
                                <tr>
                                    <td><?php echo date('d M Y (D)', strtotime($record['date'])); ?></td>
                                    <td><?php echo $record['check_in_time'] ? date('h:i A', strtotime($record['check_in_time'])) : '--'; ?></td>
                                    <td><?php echo $record['check_out_time'] ? date('h:i A', strtotime($record['check_out_time'])) : '--'; ?></td>
                                    <td><?php echo $record['working_hours'] ? number_format($record['working_hours'], 1) . 'h' : '--'; ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo $record['status'] == 'present' ? 'success' : ($record['status'] == 'absent' ? 'danger' : 'warning'); ?>">
                                            <?php echo ucfirst($record['status']); ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" style="text-align: center; padding: 20px;">No attendance records yet</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>

                    <!-- 🔥 TASKS PAGE -->
                    <?php if($currentPage == 'tasks'): ?>
                    <h2 style="margin-bottom: 20px; font-size: 22px; color: #1f2937;">✅ My Assigned Tasks</h2>

                    <!-- Task Stats -->
                    <div class="stats-grid" style="margin-bottom: 20px;">
                        <div class="stat-card">
                            <div class="stat-label">Total Tasks</div>
                            <div class="stat-value"><?php echo count($tasks); ?></div>
                            <div class="stat-change">Assigned to me</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-label">Pending</div>
                            <div class="stat-value" style="color: #3b82f6;">
                                <?php echo count(array_filter($tasks, fn($t) => $t['status'] == 'pending')); ?>
                            </div>
                            <div class="stat-change">To start</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-label">In Progress</div>
                            <div class="stat-value" style="color: #f59e0b;">
                                <?php echo count(array_filter($tasks, fn($t) => $t['status'] == 'in_progress')); ?>
                            </div>
                            <div class="stat-change">Working on</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-label">Completed</div>
                            <div class="stat-value" style="color: #10b981;">
                                <?php echo count(array_filter($tasks, fn($t) => $t['status'] == 'completed')); ?>
                            </div>
                            <div class="stat-change">Finished</div>
                        </div>
                    </div>

                    <table>
                        <thead>
                            <tr>
                                <th>Task Name</th>
                                <th>Project</th>
                                <th>Due Date</th>
                                <th>Priority</th>
                                <th>Status</th>
                                <th>Progress</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(count($tasks) > 0): ?>
                                <?php foreach($tasks as $task): ?>
                                <?php
                                    $isOverdue = (strtotime($task['due_date']) < time() && $task['status'] != 'completed');
                                    $daysLeft = ceil((strtotime($task['due_date']) - time()) / (60 * 60 * 24));
                                ?>
                                <tr style="<?php echo $isOverdue ? 'background: #fee2e2;' : ''; ?>">
                                    <td>
                                        <strong><?php echo htmlspecialchars($task['task_name']); ?></strong>
                                        <?php if($task['description']): ?>
                                        <br><small style="color: #6b7280;"><?php echo htmlspecialchars(substr($task['description'], 0, 50)) . (strlen($task['description']) > 50 ? '...' : ''); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($task['project_name'] ?? 'N/A'); ?></td>
                                    <td>
                                        <?php echo date('M d, Y', strtotime($task['due_date'])); ?>
                                        <?php if($task['status'] != 'completed'): ?>
                                            <br>
                                            <small style="color: <?php echo $isOverdue ? '#ef4444' : ($daysLeft <= 3 ? '#f59e0b' : '#10b981'); ?>; font-weight: 600;">
                                                <?php 
                                                    if($isOverdue) {
                                                        echo '⚠️ Overdue!';
                                                    } else if($daysLeft == 0) {
                                                        echo '⏰ Due Today!';
                                                    } else if($daysLeft <= 3) {
                                                        echo '⏳ ' . $daysLeft . ' days left';
                                                    } else {
                                                        echo '📅 ' . $daysLeft . ' days left';
                                                    }
                                                ?>
                                            </small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?php echo $task['priority'] == 'urgent' || $task['priority'] == 'high' ? 'danger' : ($task['priority'] == 'medium' ? 'warning' : 'primary'); ?>">
                                            <?php echo ucfirst($task['priority']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <select class="task-status-select" data-task-id="<?php echo $task['id']; ?>" data-original-value="<?php echo $task['status']; ?>">
                                            <option value="pending" <?php echo $task['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                            <option value="in_progress" <?php echo $task['status'] == 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                                            <option value="completed" <?php echo $task['status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                            <option value="blocked" <?php echo $task['status'] == 'blocked' ? 'selected' : ''; ?>>Blocked</option>
                                        </select>
                                    </td>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 10px;">
                                            <input type="range" min="0" max="100" value="<?php echo $task['progress']; ?>" 
                                                   class="task-progress-slider" data-task-id="<?php echo $task['id']; ?>"
                                                   style="width: 100px;">
                                            <strong id="progress-value-<?php echo $task['id']; ?>"><?php echo $task['progress']; ?>%</strong>
                                        </div>
                                    </td>
                                    <td>
                                        <button class="btn-edit" onclick='viewTaskDetails(<?php echo json_encode($task); ?>)'>
                                            👁️ View
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" style="text-align: center; padding: 40px;">
                                        <div style="font-size: 48px; margin-bottom: 10px;">📋</div>
                                        <p style="color: #6b7280; font-size: 16px;">No tasks assigned yet</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>

                    <!-- PROFILE PAGE -->
                    <?php if($currentPage == 'profile'): ?>
                    <h2 style="margin-bottom: 20px; font-size: 22px; color: #1f2937;">👤 My Profile</h2>
                    <div style="max-width: 600px;">
                        <div style="background: white; border-radius: 10px; padding: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.08);">
                            <div style="margin-bottom: 20px;">
                                <label style="display: block; font-weight: 600; color: #1f2937; margin-bottom: 5px;">Full Name</label>
                                <p style="color: #6b7280; padding: 10px; background: #f3f4f6; border-radius: 6px;"><?php echo htmlspecialchars($fullname); ?></p>
                            </div>
                            <div style="margin-bottom: 20px;">
                                <label style="display: block; font-weight: 600; color: #1f2937; margin-bottom: 5px;">Username</label>
                                <p style="color: #6b7280; padding: 10px; background: #f3f4f6; border-radius: 6px;"><?php echo htmlspecialchars($username); ?></p>
                            </div>
                            <div style="margin-bottom: 20px;">
                                <label style="display: block; font-weight: 600; color: #1f2937; margin-bottom: 5px;">Worker ID</label>
                                <p style="color: #6b7280; padding: 10px; background: #f3f4f6; border-radius: 6px;">#<?php echo $worker_id; ?></p>
                            </div>
                            <div style="margin-bottom: 20px;">
                                <label style="display: block; font-weight: 600; color: #1f2937; margin-bottom: 5px;">Account Status</label>
                                <p style="color: #10b981; padding: 10px; background: #f0fdf4; border-radius: 6px; font-weight: 600;">🟢 Active</p>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                </section>
            </div>
        </div>
    </div>

    <!-- Task Details Modal -->
    <div id="taskDetailsModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="taskDetailTitle">Task Details</h2>
                <span class="close" onclick="closeTaskDetailsModal()">&times;</span>
            </div>
            <div class="modal-body" id="taskDetailBody"></div>
        </div>
    </div>

    <script>
        console.log('=== Dashboard Loaded ===');

        // CHECK IN FUNCTION
        function handleCheckIn() {
            const btn = document.getElementById('checkInBtn');
            if (!btn) return;
            
            btn.classList.add('loading');
            btn.textContent = '⏳ Processing...';
            btn.disabled = true;
            
            fetch('api/attendance.php?action=check_in', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {'Content-Type': 'application/json'}
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('success', '✅ Check in successful at ' + data.data.time);
                    setTimeout(() => window.location.reload(), 1500);
                } else {
                    showNotification('error', '❌ ' + data.message);
                    btn.classList.remove('loading');
                    btn.textContent = '🟢 CHECK IN - START WORK';
                    btn.disabled = false;
                }
            })
            .catch(error => {
                showNotification('error', '❌ Connection error');
                btn.classList.remove('loading');
                btn.textContent = '🟢 CHECK IN - START WORK';
                btn.disabled = false;
            });
        }

        // CHECK OUT FUNCTION
        function handleCheckOut() {
            if (!confirm('Are you sure you want to check out and end your work?')) return;
            
            const btn = document.getElementById('checkOutBtn');
            if (!btn) return;
            
            btn.classList.add('loading');
            btn.textContent = '⏳ Processing...';
            btn.disabled = true;
            
            fetch('api/attendance.php?action=check_out', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {'Content-Type': 'application/json'}
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('success', '✅ Check out successful! You worked ' + data.data.hours + ' hours today.');
                    setTimeout(() => window.location.reload(), 1500);
                } else {
                    showNotification('error', '❌ ' + data.message);
                    btn.classList.remove('loading');
                    btn.textContent = '🔴 CHECK OUT - END WORK';
                    btn.disabled = false;
                }
            })
            .catch(error => {
                showNotification('error', '❌ Connection error');
                btn.classList.remove('loading');
                btn.textContent = '🔴 CHECK OUT - END WORK';
                btn.disabled = false;
            });
        }

        // SHOW NOTIFICATION
        function showNotification(type, message) {
            const existingNotifications = document.querySelectorAll('.notification');
            existingNotifications.forEach(n => n.remove());
            
            const notification = document.createElement('div');
            notification.className = `notification ${type}`;
            notification.textContent = message;
            document.body.appendChild(notification);
            
            setTimeout(() => notification.remove(), 3000);
        }

        // LOGOUT FUNCTION
        function logout() {
            if (confirm('Are you sure you want to logout?')) {
                window.location.href = 'api/logout.php';
            }
        }

        // REAL-TIME TIMER
        <?php if($todayAttendance && !$todayAttendance['check_out_time']): ?>
        const checkInTime = new Date('<?php echo date('Y-m-d') . ' ' . $todayAttendance['check_in_time']; ?>');

        function updateLiveTimer() {
            try {
                const now = new Date();
                const diffMs = now - checkInTime;
                const totalSeconds = Math.floor(diffMs / 1000);
                const hours = Math.floor(totalSeconds / 3600);
                const minutes = Math.floor((totalSeconds % 3600) / 60);
                const seconds = totalSeconds % 60;
                const decimalHours = (diffMs / (1000 * 60 * 60)).toFixed(2);
                
                const hoursElement = document.getElementById('workingHours');
                if (hoursElement) {
                    hoursElement.innerHTML = `
                        <span class="live-timer" style="color: #10b981; font-weight: 700; display: block; font-size: 24px;">
                            ${decimalHours}h
                        </span>
                        <span style="font-size: 13px; color: #6b7280; font-weight: normal; display: block; margin-top: 5px;">
                            ${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}
                        </span>
                    `;
                }
            } catch (error) {
                console.error('Timer error:', error);
            }
        }

        updateLiveTimer();
        setInterval(updateLiveTimer, 1000);
        <?php endif; ?>

        // TASK STATUS UPDATE
        document.querySelectorAll('.task-status-select').forEach(select => {
            select.addEventListener('change', async function() {
                const taskId = this.dataset.taskId;
                const newStatus = this.value;
                const originalValue = this.dataset.originalValue;
                
                try {
                    const response = await fetch('api/worker-task-update.php', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/json'},
                        body: JSON.stringify({
                            task_id: taskId,
                            status: newStatus
                        })
                    });
                    
                    const data = await response.json();
                    
                    if(data.success) {
                        showNotification('success', '✅ Task status updated!');
                        this.dataset.originalValue = newStatus;
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        showNotification('error', '❌ ' + data.message);
                        this.value = originalValue;
                    }
                } catch(error) {
                    showNotification('error', '❌ Connection error');
                    this.value = originalValue;
                }
            });
        });

        // TASK PROGRESS UPDATE
        document.querySelectorAll('.task-progress-slider').forEach(slider => {
            slider.addEventListener('input', function() {
                const taskId = this.dataset.taskId;
                const progress = this.value;
                document.getElementById('progress-value-' + taskId).textContent = progress + '%';
            });
            
            slider.addEventListener('change', async function() {
                const taskId = this.dataset.taskId;
                const progress = this.value;
                
                try {
                    const response = await fetch('api/worker-task-update.php', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/json'},
                        body: JSON.stringify({
                            task_id: taskId,
                            progress: progress
                        })
                    });
                    
                    const data = await response.json();
                    
                    if(data.success) {
                        showNotification('success', '✅ Progress updated!');
                    } else {
                        showNotification('error', '❌ ' + data.message);
                    }
                } catch(error) {
                    showNotification('error', '❌ Connection error');
                }
            });
        });

        // VIEW TASK DETAILS
        function viewTaskDetails(task) {
            const modal = document.getElementById('taskDetailsModal');
            const title = document.getElementById('taskDetailTitle');
            const body = document.getElementById('taskDetailBody');
            
            title.textContent = task.task_name;
            
            const dueDate = new Date(task.due_date);
            const today = new Date();
            const isOverdue = dueDate < today && task.status !== 'completed';
            
            body.innerHTML = `
                <div style="padding: 10px 0;">
                    <div style="margin-bottom: 20px;">
                        <strong style="color: #6b7280;">Description:</strong>
                        <p style="margin: 5px 0; color: #1f2937;">${task.description || 'No description provided'}</p>
                    </div>
                    
                    <div style="margin-bottom: 15px;">
                        <strong style="color: #6b7280;">Project:</strong>
                        <p style="margin: 5px 0;">${task.project_name || 'N/A'}</p>
                    </div>
                    
                    <div style="margin-bottom: 15px;">
                        <strong style="color: #6b7280;">Due Date:</strong>
                        <p style="margin: 5px 0; color: ${isOverdue ? '#ef4444' : '#1f2937'};">
                            ${dueDate.toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' })}
                            ${isOverdue ? '<span style="color: #ef4444; font-weight: 600;"> (OVERDUE!)</span>' : ''}
                        </p>
                    </div>
                    
                    <div style="margin-bottom: 15px;">
                        <strong style="color: #6b7280;">Priority:</strong>
                        <span class="badge badge-${task.priority == 'urgent' || task.priority == 'high' ? 'danger' : (task.priority == 'medium' ? 'warning' : 'primary')}">
                            ${task.priority.toUpperCase()}
                        </span>
                    </div>
                    
                    <div style="margin-bottom: 15px;">
                        <strong style="color: #6b7280;">Status:</strong>
                        <span class="badge badge-${task.status == 'completed' ? 'success' : (task.status == 'in_progress' ? 'warning' : 'primary')}">
                            ${task.status.replace('_', ' ').toUpperCase()}
                        </span>
                    </div>
                    
                    <div style="margin-bottom: 15px;">
                        <strong style="color: #6b7280;">Progress:</strong>
                        <div style="margin-top: 10px;">
                            <div style="background: #e5e7eb; height: 25px; border-radius: 15px; overflow: hidden; position: relative;">
                                <div style="background: linear-gradient(90deg, #10b981, #059669); height: 100%; width: ${task.progress}%;"></div>
                                <span style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); font-weight: 600; color: ${task.progress > 50 ? 'white' : '#1f2937'};">
                                    ${task.progress}%
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            modal.style.display = 'block';
        }

        function closeTaskDetailsModal() {
            document.getElementById('taskDetailsModal').style.display = 'none';
        }

        window.onclick = function(event) {
            if (event.target.id === 'taskDetailsModal') {
                closeTaskDetailsModal();
            }
        }
    </script>
</body>
</html>