<?php
session_start();
require_once 'config.php';

// Handle login
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $username = sanitize($input['username'] ?? '');
    $password = $input['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        respond(false, 'Username and password are required');
    }
    
    // Query user from database
    $query = "SELECT id, username, email, password, role, full_name FROM users WHERE username = ? AND status = 'active'";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        // Verify password (Plaintext comparison - simple method)
        // NOTE: For production, use password_hash() and password_verify()
        if ($password === $user['password']) {
            // Set session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['full_name'] = $user['full_name'];
            
            // Log activity
            logActivity($user['id'], 'User Login', 'IP: ' . $_SERVER['REMOTE_ADDR']);
            
            respond(true, 'Login successful', [
                'user_id' => $user['id'],
                'username' => $user['username'],
                'role' => $user['role'],
                'full_name' => $user['full_name']
            ]);
        } else {
            respond(false, 'Invalid password');
        }
    } else {
        respond(false, 'User not found');
    }
} else {
    respond(false, 'Invalid request method');
}
?>