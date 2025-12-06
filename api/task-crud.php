<?php
session_start();
require_once 'config.php';

checkAuth();

// Check if admin
if ($_SESSION['role'] != 'admin') {
    respond(false, 'Access denied');
}

$action = $_GET['action'] ?? '';

switch($action) {
    case 'create':
        createTask();
        break;
    case 'update':
        updateTask();
        break;
    case 'delete':
        deleteTask();
        break;
    default:
        respond(false, 'Invalid action');
}

function createTask() {
    global $conn;
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    $task_name = sanitize($input['task_name'] ?? '');
    $description = sanitize($input['description'] ?? '');
    $assigned_to = intval($input['assigned_to'] ?? 0);
    $project_id = intval($input['project_id'] ?? 0);
    $due_date = $input['due_date'] ?? '';
    $priority = sanitize($input['priority'] ?? 'medium');
    $status = 'pending';
    $progress = 0;
    
    // Validation
    if (empty($task_name) || $assigned_to == 0 || $project_id == 0 || empty($due_date)) {
        respond(false, 'Task name, worker, project, and due date are required');
    }
    
    // Validate priority
    if (!in_array($priority, ['low', 'medium', 'high', 'urgent'])) {
        respond(false, 'Invalid priority level');
    }
    
    // Insert task
    $query = "INSERT INTO tasks (task_name, description, assigned_to, project_id, due_date, priority, status, progress) 
              VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($query);
    
    if (!$stmt) {
        respond(false, 'Database error: ' . $conn->error);
    }
    
    $stmt->bind_param("ssiisssi", $task_name, $description, $assigned_to, $project_id, $due_date, $priority, $status, $progress);
    
    if ($stmt->execute()) {
        logActivity($_SESSION['user_id'], 'Task Created', "Task: $task_name, Worker ID: $assigned_to");
        respond(true, 'Task assigned successfully');
    } else {
        respond(false, 'Failed to assign task: ' . $stmt->error);
    }
}

function updateTask() {
    global $conn;
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    $task_id = intval($input['task_id'] ?? 0);
    $task_name = sanitize($input['task_name'] ?? '');
    $description = sanitize($input['description'] ?? '');
    $assigned_to = intval($input['assigned_to'] ?? 0);
    $project_id = intval($input['project_id'] ?? 0);
    $due_date = $input['due_date'] ?? '';
    $priority = sanitize($input['priority'] ?? 'medium');
    
    if (empty($task_name) || $assigned_to == 0 || $project_id == 0 || empty($due_date)) {
        respond(false, 'All required fields must be filled');
    }
    
    // Update task
    $query = "UPDATE tasks SET task_name = ?, description = ?, assigned_to = ?, project_id = ?, 
              due_date = ?, priority = ? WHERE id = ?";
    $stmt = $conn->prepare($query);
    
    if (!$stmt) {
        respond(false, 'Database error: ' . $conn->error);
    }
    
    $stmt->bind_param("ssiissi", $task_name, $description, $assigned_to, $project_id, $due_date, $priority, $task_id);
    
    if ($stmt->execute()) {
        logActivity($_SESSION['user_id'], 'Task Updated', "Task ID: $task_id");
        respond(true, 'Task updated successfully');
    } else {
        respond(false, 'Failed to update task: ' . $stmt->error);
    }
}

function deleteTask() {
    global $conn;
    
    $input = json_decode(file_get_contents('php://input'), true);
    $task_id = intval($input['id'] ?? 0);
    
    // Delete task
    $query = "DELETE FROM tasks WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $task_id);
    
    if ($stmt->execute()) {
        logActivity($_SESSION['user_id'], 'Task Deleted', "Task ID: $task_id");
        respond(true, 'Task deleted successfully');
    } else {
        respond(false, 'Failed to delete task');
    }
}
?>