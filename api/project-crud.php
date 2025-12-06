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
        createProject();
        break;
    case 'update':
        updateProject();
        break;
    case 'delete':
        deleteProject();
        break;
    default:
        respond(false, 'Invalid action');
}

function createProject() {
    global $conn;
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    $project_name = sanitize($input['project_name'] ?? '');
    $client_name = sanitize($input['client_name'] ?? '');
    $location = sanitize($input['location'] ?? '');
    $budget = floatval($input['budget'] ?? 0);
    $status = sanitize($input['status'] ?? 'planning');
    $progress = intval($input['progress'] ?? 0);
    $created_by = $_SESSION['user_id'];
    
    // Validation
    if (empty($project_name) || empty($client_name) || empty($location)) {
        respond(false, 'All fields are required');
    }
    
    if ($progress < 0 || $progress > 100) {
        respond(false, 'Progress must be between 0 and 100');
    }
    
    // Insert project
    $query = "INSERT INTO projects (project_name, client_name, location, budget, status, progress, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("sssdsii", $project_name, $client_name, $location, $budget, $status, $progress, $created_by);
    
    if ($stmt->execute()) {
        logActivity($_SESSION['user_id'], 'Project Created', "Project: $project_name");
        respond(true, 'Project created successfully');
    } else {
        respond(false, 'Failed to create project');
    }
}

function updateProject() {
    global $conn;
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    $project_id = intval($input['project_id'] ?? 0);
    $project_name = sanitize($input['project_name'] ?? '');
    $client_name = sanitize($input['client_name'] ?? '');
    $location = sanitize($input['location'] ?? '');
    $budget = floatval($input['budget'] ?? 0);
    $status = sanitize($input['status'] ?? 'planning');
    $progress = intval($input['progress'] ?? 0);
    
    if (empty($project_name) || empty($client_name) || empty($location)) {
        respond(false, 'All fields are required');
    }
    
    if ($progress < 0 || $progress > 100) {
        respond(false, 'Progress must be between 0 and 100');
    }
    
    // Update project
    $query = "UPDATE projects SET project_name = ?, client_name = ?, location = ?, budget = ?, status = ?, progress = ? WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("sssdsii", $project_name, $client_name, $location, $budget, $status, $progress, $project_id);
    
    if ($stmt->execute()) {
        logActivity($_SESSION['user_id'], 'Project Updated', "Project ID: $project_id");
        respond(true, 'Project updated successfully');
    } else {
        respond(false, 'Failed to update project');
    }
}

function deleteProject() {
    global $conn;
    
    $input = json_decode(file_get_contents('php://input'), true);
    $project_id = intval($input['id'] ?? 0);
    
    // Delete project
    $query = "DELETE FROM projects WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $project_id);
    
    if ($stmt->execute()) {
        logActivity($_SESSION['user_id'], 'Project Deleted', "Project ID: $project_id");
        respond(true, 'Project deleted successfully');
    } else {
        respond(false, 'Failed to delete project');
    }
}
?>