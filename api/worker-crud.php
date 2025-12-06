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
        createWorker();
        break;
    case 'update':
        updateWorker();
        break;
    case 'delete':
        deleteWorker();
        break;
    default:
        respond(false, 'Invalid action');
}

function createWorker() {
    global $conn;
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    $full_name = sanitize($input['full_name'] ?? '');
    $username = sanitize($input['username'] ?? '');
    $email = sanitize($input['email'] ?? '');
    $phone = sanitize($input['phone'] ?? '');
    $password = $input['password'] ?? '';
    $base_salary = floatval($input['base_salary'] ?? 0);
    
    // Validation
    if (empty($full_name) || empty($username) || empty($email) || empty($password)) {
        respond(false, 'All fields are required');
    }
    
    if (!isValidEmail($email)) {
        respond(false, 'Invalid email format');
    }
    
    // Check if username or email already exists
    $query = "SELECT id FROM users WHERE username = ? OR email = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ss", $username, $email);
    $stmt->execute();
    
    if ($stmt->get_result()->num_rows > 0) {
        respond(false, 'Username or email already exists');
    }
    
    // Insert into users table
    $role = 'worker';
    $status = 'active';
    
    $query = "INSERT INTO users (username, password, email, phone, full_name, role, status) VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("sssssss", $username, $password, $email, $phone, $full_name, $role, $status);
    
    if (!$stmt->execute()) {
        respond(false, 'Failed to create user');
    }
    
    $user_id = $conn->insert_id;
    
    // Insert into workers table
    $query = "INSERT INTO workers (user_id, base_salary) VALUES (?, ?)";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("id", $user_id, $base_salary);
    
    if ($stmt->execute()) {
        logActivity($_SESSION['user_id'], 'Worker Created', "Worker: $full_name");
        respond(true, 'Worker created successfully');
    } else {
        respond(false, 'Failed to create worker');
    }
}

function updateWorker() {
    global $conn;
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    $worker_id = intval($input['worker_id'] ?? 0);
    $full_name = sanitize($input['full_name'] ?? '');
    $username = sanitize($input['username'] ?? '');
    $email = sanitize($input['email'] ?? '');
    $phone = sanitize($input['phone'] ?? '');
    $password = $input['password'] ?? '';
    $base_salary = floatval($input['base_salary'] ?? 0);
    
    if (empty($full_name) || empty($username) || empty($email)) {
        respond(false, 'All fields are required');
    }
    
    // Get user_id from worker_id
    $query = "SELECT user_id FROM workers WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $worker_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    
    if (!$result) {
        respond(false, 'Worker not found');
    }
    
    $user_id = $result['user_id'];
    
    // Update users table
    if (!empty($password)) {
        $query = "UPDATE users SET username = ?, password = ?, email = ?, phone = ?, full_name = ? WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("sssssi", $username, $password, $email, $phone, $full_name, $user_id);
    } else {
        $query = "UPDATE users SET username = ?, email = ?, phone = ?, full_name = ? WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ssssi", $username, $email, $phone, $full_name, $user_id);
    }
    
    if (!$stmt->execute()) {
        respond(false, 'Failed to update user');
    }
    
    // Update workers table
    $query = "UPDATE workers SET base_salary = ? WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("di", $base_salary, $worker_id);
    
    if ($stmt->execute()) {
        logActivity($_SESSION['user_id'], 'Worker Updated', "Worker ID: $worker_id");
        respond(true, 'Worker updated successfully');
    } else {
        respond(false, 'Failed to update worker');
    }
}

function deleteWorker() {
    global $conn;
    
    $input = json_decode(file_get_contents('php://input'), true);
    $worker_id = intval($input['id'] ?? 0);
    
    // Get user_id
    $query = "SELECT user_id FROM workers WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $worker_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    
    if (!$result) {
        respond(false, 'Worker not found');
    }
    
    $user_id = $result['user_id'];
    
    // Delete worker (this will cascade delete related records if foreign keys are set)
    $query = "DELETE FROM workers WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $worker_id);
    $stmt->execute();
    
    // Delete user
    $query = "DELETE FROM users WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $user_id);
    
    if ($stmt->execute()) {
        logActivity($_SESSION['user_id'], 'Worker Deleted', "Worker ID: $worker_id");
        respond(true, 'Worker deleted successfully');
    } else {
        respond(false, 'Failed to delete worker');
    }
}
?>