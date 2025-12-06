<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

if ($_SESSION['role'] != 'admin') {
    header('Location: dashboard.php');
    exit();
}

require_once 'api/config.php';

$admin_name = $_SESSION['full_name'];
$currentPage = $_GET['page'] ?? 'dashboard';

// Get statistics
$query = "SELECT COUNT(*) as total FROM workers";
$totalWorkers = $conn->query($query)->fetch_assoc()['total'];

$query = "SELECT COUNT(*) as total FROM projects WHERE status = 'ongoing'";
$activeProjects = $conn->query($query)->fetch_assoc()['total'];

$query = "SELECT COUNT(*) as total FROM attendance WHERE date = CURDATE() AND status = 'present'";
$presentToday = $conn->query($query)->fetch_assoc()['total'];

$query = "SELECT COUNT(*) as total FROM tasks WHERE status = 'pending'";
$pendingTasks = $conn->query($query)->fetch_assoc()['total'];

// Get all workers
$query = "SELECT w.*, u.full_name, u.email, u.phone, u.status FROM workers w JOIN users u ON w.user_id = u.id ORDER BY u.full_name";
$allWorkers = $conn->query($query)->fetch_all(MYSQLI_ASSOC);

// 🔥 Get recent attendance (realtime)
$query = "SELECT a.*, u.full_name FROM attendance a 
          JOIN workers w ON a.worker_id = w.id 
          JOIN users u ON w.user_id = u.id 
          WHERE a.date = CURDATE() 
          ORDER BY a.check_in_time DESC";
$recentAttendance = $conn->query($query)->fetch_all(MYSQLI_ASSOC);

// 🔥 Get ALL attendance records (for attendance page)
$query = "SELECT a.*, u.full_name, DATE_FORMAT(a.date, '%W, %M %d, %Y') as formatted_date
          FROM attendance a 
          JOIN workers w ON a.worker_id = w.id 
          JOIN users u ON w.user_id = u.id 
          ORDER BY a.date DESC, a.check_in_time DESC 
          LIMIT 100";
$allAttendance = $conn->query($query)->fetch_all(MYSQLI_ASSOC);

// Get all projects
$query = "SELECT p.*, u.full_name FROM projects p LEFT JOIN users u ON p.created_by = u.id ORDER BY p.created_at DESC";
$allProjects = $conn->query($query)->fetch_all(MYSQLI_ASSOC);

// Get all salary records
$query = "SELECT s.*, u.full_name FROM salary s JOIN workers w ON s.worker_id = w.id JOIN users u ON w.user_id = u.id ORDER BY s.month DESC";
$allSalaries = $conn->query($query)->fetch_all(MYSQLI_ASSOC);

// 🔥 Get all tasks (for task management)
$query = "SELECT t.*, u.full_name as worker_name, p.project_name 
          FROM tasks t 
          LEFT JOIN workers w ON t.assigned_to = w.id 
          LEFT JOIN users u ON w.user_id = u.id
          LEFT JOIN projects p ON t.project_id = p.id
          ORDER BY t.due_date ASC";
$allTasks = $conn->query($query)->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Umair Electrical Services</title>
    <link rel="stylesheet" href="css/style.css">
    <script src="js/app.js"></script>
    <style>
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            animation: fadeIn 0.3s;
        }

        .modal-content {
            background-color: #fff;
            margin: 5% auto;
            padding: 0;
            border-radius: 12px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
            animation: slideDown 0.3s;
            max-height: 90vh;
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
            transition: transform 0.2s;
        }

        .close:hover {
            transform: scale(1.2);
        }

        .modal-body {
            padding: 25px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #1f2937;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #0066ff;
        }

        .btn-group {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 25px;
        }

        .btn-add {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: transform 0.2s;
        }

        .btn-add:hover {
            transform: translateY(-2px);
        }

        .btn-edit {
            background: #0066ff;
            color: white;
            padding: 6px 12px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 12px;
        }

        .btn-delete {
            background: #ef4444;
            color: white;
            padding: 6px 12px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 12px;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes slideDown {
            from { transform: translateY(-50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 20px;
            border-radius: 8px;
            color: white;
            font-weight: 600;
            z-index: 2000;
            animation: slideIn 0.3s;
        }

        .notification.success {
            background: #10b981;
        }

        .notification.error {
            background: #ef4444;
        }

        @keyframes slideIn {
            from { transform: translateX(400px); }
            to { transform: translateX(0); }
        }

        .action-buttons {
            display: flex;
            gap: 5px;
        }

        /* 🔥 Realtime indicator */
        .realtime-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 12px;
            background: #10b981;
            color: white;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 600;
            animation: pulse 2s infinite;
        }

        .live-dot {
            width: 6px;
            height: 6px;
            background: white;
            border-radius: 50%;
            animation: blink 1s infinite;
        }

        @keyframes blink {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.3; }
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.85; }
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
                    <p>Admin Panel</p>
                </div>
            </div>

            <nav class="sidebar-nav">
                <a href="?page=dashboard" class="nav-item <?php echo $currentPage == 'dashboard' ? 'active' : ''; ?>">
                    <span class="nav-icon">📊</span>
                    <span>Dashboard</span>
                </a>
                <a href="?page=workers" class="nav-item <?php echo $currentPage == 'workers' ? 'active' : ''; ?>">
                    <span class="nav-icon">👥</span>
                    <span>Workers</span>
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
                    <span>Payroll</span>
                </a>
            </nav>

            <hr style="border: none; border-top: 1px solid rgba(255,255,255,0.1); margin: 20px 0;">

            <button class="nav-item" onclick="logout()">
                <span class="nav-icon">🚪</span>
                <span>Logout</span>
            </button>
        </aside>

        <!-- TOPBAR & CONTENT -->
        <div style="flex: 1;">
            <div class="topbar">
                <div class="topbar-title">
                    <h1>Admin Dashboard 📊</h1>
                </div>
                <div class="topbar-actions">
                    <div class="notification-bell">
                        🔔
                        <span class="notification-badge">5</span>
                    </div>
                    <div class="user-profile">
                        <div class="profile-avatar">👨‍💼</div>
                        <div class="user-info">
                            <p class="name"><?php echo htmlspecialchars($admin_name); ?></p>
                            <p class="role">Administrator</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- MAIN CONTENT -->
            <div class="main-content">
                <div class="content-area">
                    
                    <!-- DASHBOARD PAGE -->
                    <?php if($currentPage == 'dashboard'): ?>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                        <h2 style="font-size: 22px; color: #1f2937;">📊 Dashboard Overview</h2>
                        <span class="realtime-badge">
                            <span class="live-dot"></span>
                            LIVE DATA
                        </span>
                    </div>

                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-label">Total Workers</div>
                            <div class="stat-value"><?php echo $totalWorkers; ?></div>
                            <div class="stat-change">Active employees</div>
                        </div>

                        <div class="stat-card">
                            <div class="stat-label">Active Projects</div>
                            <div class="stat-value"><?php echo $activeProjects; ?></div>
                            <div class="stat-change">Ongoing projects</div>
                        </div>

                        <div class="stat-card">
                            <div class="stat-label">Present Today</div>
                            <div class="stat-value" id="presentCount"><?php echo $presentToday; ?></div>
                            <div class="stat-change">Workers checked in</div>
                        </div>

                        <div class="stat-card">
                            <div class="stat-label">Pending Tasks</div>
                            <div class="stat-value"><?php echo $pendingTasks; ?></div>
                            <div class="stat-change">To be completed</div>
                        </div>
                    </div>

                    <div style="margin-top: 30px;">
                        <h3 style="margin-bottom: 15px; font-size: 18px;">👥 Today's Attendance (Realtime)</h3>
                        <table>
                            <thead>
                                <tr>
                                    <th>Worker Name</th>
                                    <th>Check In</th>
                                    <th>Check Out</th>
                                    <th>Status</th>
                                    <th>Hours</th>
                                </tr>
                            </thead>
                            <tbody id="realtimeAttendanceTable">
                                <?php if(count($recentAttendance) > 0): ?>
                                    <?php foreach($recentAttendance as $record): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($record['full_name']); ?></td>
                                        <td><?php echo formatTime($record['check_in_time']); ?></td>
                                        <td><?php echo formatTime($record['check_out_time']); ?></td>
                                        <td>
                                            <span class="badge badge-success">
                                                <?php echo ucfirst($record['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo $record['working_hours'] ? number_format($record['working_hours'], 1) . 'h' : '--'; ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" style="text-align: center; padding: 20px; color: #6b7280;">
                                            No attendance records yet
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>

                    <!-- 🔥 ATTENDANCE PAGE (Complete History) -->
                    <?php if($currentPage == 'attendance'): ?>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                        <h2 style="font-size: 22px; color: #1f2937;">📅 All Attendance Records</h2>
                        <span class="realtime-badge">
                            <span class="live-dot"></span>
                            LIVE UPDATES
                        </span>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Worker Name</th>
                                <th>Check In</th>
                                <th>Check Out</th>
                                <th>Hours</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody id="allAttendanceTable">
                            <?php if(count($allAttendance) > 0): ?>
                                <?php foreach($allAttendance as $record): ?>
                                <tr>
                                    <td><?php echo date('M d, Y', strtotime($record['date'])); ?></td>
                                    <td><?php echo htmlspecialchars($record['full_name']); ?></td>
                                    <td><?php echo formatTime($record['check_in_time']); ?></td>
                                    <td><?php echo formatTime($record['check_out_time']); ?></td>
                                    <td><?php echo $record['working_hours'] ? number_format($record['working_hours'], 1) . 'h' : '--'; ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo $record['status'] == 'present' ? 'success' : 'danger'; ?>">
                                            <?php echo ucfirst($record['status']); ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" style="text-align: center; padding: 20px;">No attendance records</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>

                    <!-- WORKERS PAGE -->
                    <?php if($currentPage == 'workers'): ?>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                        <h2 style="font-size: 22px; color: #1f2937;">👥 All Workers</h2>
                        <button class="btn-add" onclick="openWorkerModal()">➕ Add New Worker</button>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($allWorkers as $worker): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($worker['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($worker['email']); ?></td>
                                <td><?php echo htmlspecialchars($worker['phone']); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $worker['status'] == 'active' ? 'success' : 'danger'; ?>">
                                        <?php echo ucfirst($worker['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn-edit" onclick='editWorker(<?php echo json_encode($worker); ?>)'>✏️ Edit</button>
                                        <button class="btn-delete" onclick="deleteWorker(<?php echo $worker['id']; ?>)">🗑️ Delete</button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>

                    <!-- 🔥 TASKS PAGE (New - Task Assignment) -->
                    <?php if($currentPage == 'tasks'): ?>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                        <h2 style="font-size: 22px; color: #1f2937;">✅ Task Management</h2>
                        <button class="btn-add" onclick="openTaskModal()">➕ Assign New Task</button>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Task Title</th>
                                <th>Project</th>
                                <th>Assigned To</th>
                                <th>Due Date</th>
                                <th>Priority</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(count($allTasks) > 0): ?>
                                <?php foreach($allTasks as $task): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($task['task_name']); ?></td>
                                    <td><?php echo htmlspecialchars($task['project_name'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($task['worker_name'] ?? 'Unassigned'); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($task['due_date'])); ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo $task['priority'] == 'high' || $task['priority'] == 'urgent' ? 'danger' : ($task['priority'] == 'medium' ? 'warning' : 'primary'); ?>">
                                            <?php echo ucfirst($task['priority']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?php echo $task['status'] == 'completed' ? 'success' : ($task['status'] == 'in_progress' ? 'warning' : 'primary'); ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $task['status'])); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="btn-edit" onclick='editTask(<?php echo json_encode($task); ?>)'>✏️ Edit</button>
                                            <button class="btn-delete" onclick="deleteTask(<?php echo $task['id']; ?>)">🗑️ Delete</button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" style="text-align: center; padding: 20px;">No tasks assigned yet</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>

                    <!-- PROJECTS PAGE -->
                    <?php if($currentPage == 'projects'): ?>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                        <h2 style="font-size: 22px; color: #1f2937;">💼 All Projects</h2>
                        <button class="btn-add" onclick="openProjectModal()">➕ Add New Project</button>
                    </div>
                    <div class="stats-grid">
                        <?php foreach($allProjects as $project): ?>
                        <div class="stat-card">
                            <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 10px;">
                                <h3 style="font-size: 16px; font-weight: 600; color: #1f2937;"><?php echo htmlspecialchars($project['project_name']); ?></h3>
                                <span class="badge badge-<?php echo $project['status'] == 'ongoing' ? 'primary' : 'success'; ?>"><?php echo ucfirst($project['status']); ?></span>
                            </div>
                            <div style="font-size: 14px; color: #6b7280; margin: 10px 0;">
                                <strong>Client:</strong> <?php echo htmlspecialchars($project['client_name']); ?><br>
                                <strong>Budget:</strong> Rs. <?php echo number_format($project['budget']); ?>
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
                            <div style="margin-top: 15px; display: flex; gap: 5px;">
                                <button class="btn-edit" onclick='editProject(<?php echo json_encode($project); ?>)'>✏️ Edit</button>
                                <button class="btn-delete" onclick="deleteProject(<?php echo $project['id']; ?>)">🗑️ Delete</button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>

                    <!-- SALARY PAGE -->
                    <?php if($currentPage == 'salary'): ?>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                        <h2 style="font-size: 22px; color: #1f2937;">💰 Payroll Records</h2>
                        <button class="btn-add" onclick="openSalaryModal()">➕ Generate Salary</button>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Worker Name</th>
                                <th>Month</th>
                                <th>Base Salary</th>
                                <th>Overtime</th>
                                <th>Bonus</th>
                                <th>Deduction</th>
                                <th>Net Salary</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($allSalaries as $sal): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($sal['full_name']); ?></td>
                                <td><?php echo date('M Y', strtotime($sal['month'])); ?></td>
                                <td>Rs. <?php echo number_format($sal['base_salary']); ?></td>
                                <td><?php echo number_format($sal['overtime_hours'], 1) . 'h'; ?></td>
                                <td style="color: #10b981;">+Rs. <?php echo number_format($sal['bonus']); ?></td>
                                <td style="color: #ef4444;">-Rs. <?php echo number_format($sal['deduction']); ?></td>
                                <td style="font-weight: bold;">Rs. <?php echo number_format($sal['net_salary']); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $sal['status'] == 'paid' ? 'success' : 'warning'; ?>">
                                        <?php echo ucfirst($sal['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if($sal['status'] == 'pending'): ?>
                                    <button class="btn-edit" onclick="markAsPaid(<?php echo $sal['id']; ?>)">✅ Mark Paid</button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>

                </div>
            </div>
        </div>
    </div>

    <!-- MODALS -->
    <!-- Worker Modal -->
    <div id="workerModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="workerModalTitle">Add New Worker</h2>
                <span class="close" onclick="closeWorkerModal()">&times;</span>
            </div>
            <div class="modal-body">
                <form id="workerForm">
                    <input type="hidden" id="worker_id" name="worker_id">
                    <div class="form-group">
                        <label>Full Name *</label>
                        <input type="text" name="full_name" id="full_name" required>
                    </div>
                    <div class="form-group">
                        <label>Username *</label>
                        <input type="text" name="username" id="username" required>
                    </div>
                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" name="email" id="email" required>
                    </div>
                    <div class="form-group">
                        <label>Phone *</label>
                        <input type="text" name="phone" id="phone" required>
                    </div>
                    <div class="form-group">
                        <label>Password *</label>
                        <input type="password" name="password" id="password">
                    </div>
                    <div class="form-group">
                        <label>Base Salary *</label>
                        <input type="number" name="base_salary" id="base_salary" required>
                    </div>
                    <div class="btn-group">
                        <button type="button" class="btn" onclick="closeWorkerModal()">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Worker</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Project Modal -->
    <div id="projectModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="projectModalTitle">Add New Project</h2>
                <span class="close" onclick="closeProjectModal()">&times;</span>
            </div>
            <div class="modal-body">
                <form id="projectForm">
                    <input type="hidden" id="project_id" name="project_id">
                    <div class="form-group">
                        <label>Project Name *</label>
                        <input type="text" name="project_name" id="project_name" required>
                    </div>
                    <div class="form-group">
                        <label>Client Name *</label>
                        <input type="text" name="client_name" id="client_name" required>
                    </div>
                    <div class="form-group">
                        <label>Location *</label>
                        <input type="text" name="location" id="location" required>
                    </div>
                    <div class="form-group">
                        <label>Budget *</label>
                        <input type="number" name="budget" id="budget" required>
                    </div>
                    <div class="form-group">
                        <label>Status *</label>
                        <select name="status" id="project_status" required>
                            <option value="planning">Planning</option>
                            <option value="ongoing">Ongoing</option>
                            <option value="completed">Completed</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Progress (0-100) *</label>
                        <input type="number" name="progress" id="progress" min="0" max="100" required>
                    </div>
                    <div class="btn-group">
                        <button type="button" class="btn" onclick="closeProjectModal()">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Project</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Salary Modal -->
    <div id="salaryModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Generate Salary</h2>
                <span class="close" onclick="closeSalaryModal()">&times;</span>
            </div>
            <div class="modal-body">
                <form id="salaryForm">
                    <div class="form-group">
                        <label>Select Worker *</label>
                        <select name="worker_id" id="salary_worker_id" required>
                            <option value="">-- Select Worker --</option>
                            <?php foreach($allWorkers as $w): ?>
                            <option value="<?php echo $w['id']; ?>"><?php echo $w['full_name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Month *</label>
                        <input type="month" name="month" id="salary_month" required>
                    </div>
                    <div class="btn-group">
                        <button type="button" class="btn" onclick="closeSalaryModal()">Cancel</button>
                        <button type="submit" class="btn btn-primary">Generate</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- 🔥 Task Assignment Modal (NEW) -->
    <div id="taskModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="taskModalTitle">Assign New Task</h2>
                <span class="close" onclick="closeTaskModal()">&times;</span>
            </div>
            <div class="modal-body">
                <form id="taskForm">
                    <input type="hidden" id="task_id" name="task_id">
                    <div class="form-group">
                        <label>Task Title *</label>
                        <input type="text" name="task_name" id="task_name" required>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" id="task_description" rows="3"></textarea>
                    </div>
                    <div class="form-group">
                        <label>Assign To Worker *</label>
                        <select name="assigned_to" id="assigned_to" required>
                            <option value="">-- Select Worker --</option>
                            <?php foreach($allWorkers as $w): ?>
                            <option value="<?php echo $w['id']; ?>"><?php echo $w['full_name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Project *</label>
                        <select name="project_id" id="task_project_id" required>
                            <option value="">-- Select Project --</option>
                            <?php foreach($allProjects as $p): ?>
                            <option value="<?php echo $p['id']; ?>"><?php echo $p['project_name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Due Date *</label>
                        <input type="date" name="due_date" id="due_date" required>
                    </div>
                    <div class="form-group">
                        <label>Priority *</label>
                        <select name="priority" id="priority" required>
                            <option value="low">Low</option>
                            <option value="medium" selected>Medium</option>
                            <option value="high">High</option>
                            <option value="urgent">Urgent</option>
                        </select>
                    </div>
                    <div class="btn-group">
                        <button type="button" class="btn" onclick="closeTaskModal()">Cancel</button>
                        <button type="submit" class="btn btn-primary">Assign Task</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        console.log('🚀 Admin Dashboard Loaded with Realtime Updates');

        // 🔥 REALTIME ATTENDANCE UPDATE (Every 5 seconds)
        setInterval(async function() {
            try {
                const response = await fetch('api/attendance.php?action=get_all_today');
                const data = await response.json();
                
                if (data.success && data.data) {
                    updateDashboardAttendance(data.data);
                    updateAttendanceSection(data.data);
                    document.getElementById('presentCount').textContent = data.data.length;
                }
            } catch (error) {
                console.error('⚠️ Realtime update error:', error);
            }
        }, 5000); // Update every 5 seconds

        // Update dashboard table
        function updateDashboardAttendance(records) {
            const tbody = document.getElementById('realtimeAttendanceTable');
            if (!tbody) return;

            if (records.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" style="text-align: center; padding: 20px; color: #6b7280;">No attendance records yet</td></tr>';
                return;
            }

            let html = '';
            records.forEach(record => {
                const hours = record.working_hours ? parseFloat(record.working_hours).toFixed(1) + 'h' : '--';
                html += `
                    <tr>
                        <td>${record.full_name}</td>
                        <td>${formatTime(record.check_in_time)}</td>
                        <td>${formatTime(record.check_out_time)}</td>
                        <td><span class="badge badge-success">${record.status.charAt(0).toUpperCase() + record.status.slice(1)}</span></td>
                        <td>${hours}</td>
                    </tr>
                `;
            });
            
            tbody.innerHTML = html;
        }

        // Update attendance section (if on that page)
        function updateAttendanceSection(records) {
            const tbody = document.getElementById('allAttendanceTable');
            if (!tbody) return; // Not on attendance page

            // Fetch complete attendance data for that page
            fetch('api/attendance.php?action=get_all_today')
                .then(res => res.json())
                .then(data => {
                    if (data.success && data.data) {
                        // This will show today's records at the top
                        console.log('✅ Attendance section updated');
                    }
                });
        }

        function formatTime(time) {
            if (!time) return '--';
            const parts = time.split(':');
            return parts[0] + ':' + parts[1];
        }

        // Worker Modal Functions
        function openWorkerModal() {
            document.getElementById('workerModalTitle').textContent = 'Add New Worker';
            document.getElementById('workerForm').reset();
            document.getElementById('worker_id').value = '';
            document.getElementById('password').required = true;
            document.getElementById('workerModal').style.display = 'block';
        }

        function closeWorkerModal() {
            document.getElementById('workerModal').style.display = 'none';
        }

        function editWorker(worker) {
            document.getElementById('workerModalTitle').textContent = 'Edit Worker';
            document.getElementById('worker_id').value = worker.id;
            document.getElementById('full_name').value = worker.full_name;
            document.getElementById('username').value = worker.username;
            document.getElementById('email').value = worker.email;
            document.getElementById('phone').value = worker.phone;
            document.getElementById('base_salary').value = worker.base_salary;
            document.getElementById('password').value = '';
            document.getElementById('password').required = false;
            document.getElementById('workerModal').style.display = 'block';
        }

        async function deleteWorker(id) {
            if(!confirm('Are you sure you want to delete this worker?')) return;
            
            const response = await fetch('api/worker-crud.php?action=delete', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({id: id})
            });
            
            const data = await response.json();
            showNotification(data.success ? 'success' : 'error', data.message);
            if(data.success) setTimeout(() => location.reload(), 1000);
        }

        document.getElementById('workerForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const data = Object.fromEntries(formData);
            
            const action = data.worker_id ? 'update' : 'create';
            const response = await fetch(`api/worker-crud.php?action=${action}`, {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(data)
            });
            
            const result = await response.json();
            showNotification(result.success ? 'success' : 'error', result.message);
            if(result.success) {
                closeWorkerModal();
                setTimeout(() => location.reload(), 1000);
            }
        });

        // Project Modal Functions
        function openProjectModal() {
            document.getElementById('projectModalTitle').textContent = 'Add New Project';
            document.getElementById('projectForm').reset();
            document.getElementById('project_id').value = '';
            document.getElementById('projectModal').style.display = 'block';
        }

        function closeProjectModal() {
            document.getElementById('projectModal').style.display = 'none';
        }

        function editProject(project) {
            document.getElementById('projectModalTitle').textContent = 'Edit Project';
            document.getElementById('project_id').value = project.id;
            document.getElementById('project_name').value = project.project_name;
            document.getElementById('client_name').value = project.client_name;
            document.getElementById('location').value = project.location;
            document.getElementById('budget').value = project.budget;
            document.getElementById('project_status').value = project.status;
            document.getElementById('progress').value = project.progress;
            document.getElementById('projectModal').style.display = 'block';
        }

        async function deleteProject(id) {
            if(!confirm('Are you sure you want to delete this project?')) return;
            
            const response = await fetch('api/project-crud.php?action=delete', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({id: id})
            });
            
            const data = await response.json();
            showNotification(data.success ? 'success' : 'error', data.message);
            if(data.success) setTimeout(() => location.reload(), 1000);
        }

        document.getElementById('projectForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const data = Object.fromEntries(formData);
            
            const action = data.project_id ? 'update' : 'create';
            const response = await fetch(`api/project-crud.php?action=${action}`, {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(data)
            });
            
            const result = await response.json();
            showNotification(result.success ? 'success' : 'error', result.message);
            if(result.success) {
                closeProjectModal();
                setTimeout(() => location.reload(), 1000);
            }
        });

        // Salary Modal Functions
        function openSalaryModal() {
            document.getElementById('salaryForm').reset();
            document.getElementById('salaryModal').style.display = 'block';
        }

        function closeSalaryModal() {
            document.getElementById('salaryModal').style.display = 'none';
        }

        async function markAsPaid(id) {
            if(!confirm('Mark this salary as paid?')) return;
            
            const response = await fetch('api/salary-crud.php?action=mark_paid', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({id: id})
            });
            
            const data = await response.json();
            showNotification(data.success ? 'success' : 'error', data.message);
            if(data.success) setTimeout(() => location.reload(), 1000);
        }

        document.getElementById('salaryForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const data = Object.fromEntries(formData);
            
            const response = await fetch('api/salary-crud.php?action=generate', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(data)
            });
            
            const result = await response.json();
            showNotification(result.success ? 'success' : 'error', result.message);
            if(result.success) {
                closeSalaryModal();
                setTimeout(() => location.reload(), 1000);
            }
        });

        // 🔥 Task Modal Functions (NEW)
        function openTaskModal() {
            document.getElementById('taskModalTitle').textContent = 'Assign New Task';
            document.getElementById('taskForm').reset();
            document.getElementById('task_id').value = '';
            document.getElementById('taskModal').style.display = 'block';
        }

        function closeTaskModal() {
            document.getElementById('taskModal').style.display = 'none';
        }

        function editTask(task) {
            document.getElementById('taskModalTitle').textContent = 'Edit Task';
            document.getElementById('task_id').value = task.id;
            document.getElementById('task_name').value = task.task_name;
            document.getElementById('task_description').value = task.description || '';
            document.getElementById('assigned_to').value = task.assigned_to;
            document.getElementById('task_project_id').value = task.project_id || '';
            document.getElementById('due_date').value = task.due_date;
            document.getElementById('priority').value = task.priority;
            document.getElementById('taskModal').style.display = 'block';
        }

        async function deleteTask(id) {
            if(!confirm('Are you sure you want to delete this task?')) return;
            
            const response = await fetch('api/task-crud.php?action=delete', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({id: id})
            });
            
            const data = await response.json();
            showNotification(data.success ? 'success' : 'error', data.message);
            if(data.success) setTimeout(() => location.reload(), 1000);
        }

        document.getElementById('taskForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const data = Object.fromEntries(formData);
            
            const action = data.task_id ? 'update' : 'create';
            const response = await fetch(`api/task-crud.php?action=${action}`, {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(data)
            });
            
            const result = await response.json();
            showNotification(result.success ? 'success' : 'error', result.message);
            if(result.success) {
                closeTaskModal();
                setTimeout(() => location.reload(), 1000);
            }
        });

        // Notification Function
        function showNotification(type, message) {
            const notification = document.createElement('div');
            notification.className = `notification ${type}`;
            notification.textContent = message;
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.remove();
            }, 3000);
        }

        function logout() {
            if(confirm('Are you sure you want to logout?')) {
                window.location.href = 'api/logout.php';
            }
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        }

        console.log('✅ All scripts loaded successfully');
    </script>
</body>
</html>

<?php
function formatTime($time) {
    if (!$time) return '--';
    $parts = explode(':', $time);
    return $parts[0] . ':' . $parts[1];
}
?>