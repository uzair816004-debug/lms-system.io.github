<?php
session_start();
require_once 'config.php';

checkAuth();

// Only workers can use this
if ($_SESSION['role'] != 'worker') {
    respond(false, 'Access denied');
}

$input = json_decode(file_get_contents('php://input'), true);

$task_id = intval($input['task_id'] ?? 0);
$worker_id = $_SESSION['worker_id'] ?? 0;

if (!$task_id || !$worker_id) {
    respond(false, 'Invalid request');
}

// Verify task belongs to this worker
$query = "SELECT * FROM tasks WHERE id = ? AND assigned_to = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $task_id, $worker_id);
$stmt->execute();
$task = $stmt->get_result()->fetch_assoc();

if (!$task) {
    respond(false, 'Task not found or not assigned to you');
}

// Update status if provided
if (isset($input['status'])) {
    $status = sanitize($input['status']);
    
    if (!in_array($status, ['pending', 'in_progress', 'completed', 'blocked'])) {
        respond(false, 'Invalid status');
    }
    
    $query = "UPDATE tasks SET status = ? WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("si", $status, $task_id);
    
    if ($stmt->execute()) {
        logActivity($_SESSION['user_id'], 'Task Status Updated', "Task ID: $task_id, Status: $status");
        respond(true, 'Task status updated successfully');
    } else {
        respond(false, 'Failed to update status');
    }
}

// Update progress if provided
if (isset($input['progress'])) {
    $progress = intval($input['progress']);
    
    if ($progress < 0 || $progress > 100) {
        respond(false, 'Progress must be between 0 and 100');
    }
    
    // Auto-update status based on progress
    $newStatus = $task['status'];
    if ($progress == 0) {
        $newStatus = 'pending';
    } else if ($progress > 0 && $progress < 100) {
        $newStatus = 'in_progress';
    } else if ($progress == 100) {
        $newStatus = 'completed';
    }
    
    $query = "UPDATE tasks SET progress = ?, status = ? WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("isi", $progress, $newStatus, $task_id);
    
    if ($stmt->execute()) {
        logActivity($_SESSION['user_id'], 'Task Progress Updated', "Task ID: $task_id, Progress: $progress%");
        respond(true, 'Task progress updated successfully');
    } else {
        respond(false, 'Failed to update progress');
    }
}

respond(false, 'No valid update parameters provided');
?>