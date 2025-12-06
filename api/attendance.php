<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set JSON header
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Start session
session_start();

// Include config
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    respond(false, 'Unauthorized - Please login first');
}

// Get worker ID from session
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// If worker, get worker_id
if ($role == 'worker') {
    $worker_query = "SELECT id FROM workers WHERE user_id = ?";
    $worker_stmt = $conn->prepare($worker_query);
    $worker_stmt->bind_param("i", $user_id);
    $worker_stmt->execute();
    $worker_result = $worker_stmt->get_result()->fetch_assoc();

    if (!$worker_result) {
        respond(false, 'Worker record not found. Please contact administrator.');
    }

    $worker_id = $worker_result['id'];
    $_SESSION['worker_id'] = $worker_id;
}

// Get action
$action = $_GET['action'] ?? '';

// Route actions
switch($action) {
    case 'check_in':
        checkIn($worker_id ?? null);
        break;
        
    case 'check_out':
        checkOut($worker_id ?? null);
        break;
        
    case 'get_today':
        getTodayAttendance($worker_id ?? null);
        break;
        
    case 'get_all_today':
        // NEW: For admin to get all workers' attendance
        getAllTodayAttendance();
        break;
        
    case 'get_history':
        getAttendanceHistory($worker_id ?? null);
        break;
        
    default:
        respond(false, 'Invalid action: ' . $action);
}

// CHECK IN FUNCTION
function checkIn($worker_id) {
    global $conn;
    
    if (!$worker_id) {
        respond(false, 'Worker ID not found');
    }
    
    $date = date('Y-m-d');
    $time = date('H:i:s');
    
    error_log("Check In - Worker: $worker_id, Date: $date, Time: $time");
    
    try {
        // Check if already checked in today
        $query = "SELECT id FROM attendance WHERE worker_id = ? AND date = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("is", $worker_id, $date);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            respond(false, 'You have already checked in today');
        }
        
        // Insert new attendance record
        $status = 'present';
        $query = "INSERT INTO attendance (worker_id, date, check_in_time, status) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($query);
        
        if (!$stmt) {
            error_log("❌ Prepare failed: " . $conn->error);
            respond(false, 'Database error: ' . $conn->error);
        }
        
        $stmt->bind_param("isss", $worker_id, $date, $time, $status);
        
        if ($stmt->execute()) {
            error_log("✅ Check in successful - Worker: $worker_id");
            logActivity($_SESSION['user_id'], 'Check In', "Worker ID: $worker_id");
            
            respond(true, 'Check in successful', [
                'time' => date('h:i A', strtotime($time)),
                'date' => $date,
                'worker_id' => $worker_id
            ]);
        } else {
            error_log("❌ Execute failed: " . $stmt->error);
            respond(false, 'Check in failed: ' . $stmt->error);
        }
        
    } catch (Exception $e) {
        error_log("Exception in checkIn: " . $e->getMessage());
        respond(false, 'Exception: ' . $e->getMessage());
    }
}

// CHECK OUT FUNCTION
function checkOut($worker_id) {
    global $conn;
    
    if (!$worker_id) {
        respond(false, 'Worker ID not found');
    }
    
    $date = date('Y-m-d');
    $time = date('H:i:s');
    
    error_log("Check Out - Worker: $worker_id, Date: $date, Time: $time");
    
    try {
        // Get today's record
        $query = "SELECT id, check_in_time, check_out_time FROM attendance WHERE worker_id = ? AND date = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("is", $worker_id, $date);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        
        if (!$result) {
            respond(false, 'No check in record found. Please check in first.');
        }
        
        if ($result['check_out_time']) {
            respond(false, 'You have already checked out today');
        }
        
        // Calculate hours
        $checkInTime = strtotime($date . ' ' . $result['check_in_time']);
        $checkOutTime = strtotime($date . ' ' . $time);
        $hours = ($checkOutTime - $checkInTime) / 3600;
        $hours = round($hours, 2);
        
        // Update with checkout time
        $query = "UPDATE attendance SET check_out_time = ?, working_hours = ? WHERE id = ?";
        $stmt = $conn->prepare($query);
        
        if (!$stmt) {
            error_log("❌ Update prepare failed: " . $conn->error);
            respond(false, 'Database prepare error: ' . $conn->error);
        }
        
        $stmt->bind_param("sdi", $time, $hours, $result['id']);
        
        if ($stmt->execute()) {
            error_log("✅ Check out successful - Worker: $worker_id, Hours: $hours");
            logActivity($_SESSION['user_id'], 'Check Out', "Worker ID: $worker_id, Hours: $hours");
            
            respond(true, 'Check out successful', [
                'hours' => $hours,
                'time' => date('h:i A', strtotime($time)),
                'date' => $date
            ]);
        } else {
            error_log("❌ Execute failed: " . $stmt->error);
            respond(false, 'Check out failed: ' . $stmt->error);
        }
        
    } catch (Exception $e) {
        error_log("Exception in checkOut: " . $e->getMessage());
        respond(false, 'Exception: ' . $e->getMessage());
    }
}

// GET TODAY'S ATTENDANCE (For worker)
function getTodayAttendance($worker_id) {
    global $conn;
    
    if (!$worker_id) {
        respond(false, 'Worker ID not found');
    }
    
    $date = date('Y-m-d');
    
    try {
        $query = "SELECT * FROM attendance WHERE worker_id = ? AND date = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("is", $worker_id, $date);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        
        if ($result) {
            respond(true, 'Today attendance found', $result);
        } else {
            respond(true, 'No attendance record for today', null);
        }
        
    } catch (Exception $e) {
        respond(false, 'Exception: ' . $e->getMessage());
    }
}

// 🔥 NEW: GET ALL TODAY'S ATTENDANCE (For admin realtime updates)
function getAllTodayAttendance() {
    global $conn, $role;
    
    // Only admin can access
    if ($role != 'admin') {
        respond(false, 'Access denied');
    }
    
    $date = date('Y-m-d');
    
    try {
        $query = "SELECT a.*, u.full_name, w.id as worker_id 
                  FROM attendance a 
                  JOIN workers w ON a.worker_id = w.id 
                  JOIN users u ON w.user_id = u.id 
                  WHERE a.date = ? 
                  ORDER BY a.check_in_time DESC";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("s", $date);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        
        respond(true, 'All attendance records retrieved', $result);
        
    } catch (Exception $e) {
        respond(false, 'Exception: ' . $e->getMessage());
    }
}

// GET ATTENDANCE HISTORY
function getAttendanceHistory($worker_id) {
    global $conn;
    
    if (!$worker_id) {
        respond(false, 'Worker ID not found');
    }
    
    $days = 30;
    $startDate = date('Y-m-d', strtotime('-' . $days . ' days'));
    $endDate = date('Y-m-d');
    
    try {
        $query = "SELECT * FROM attendance WHERE worker_id = ? AND date BETWEEN ? AND ? ORDER BY date DESC LIMIT 30";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("iss", $worker_id, $startDate, $endDate);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        
        respond(true, 'Attendance history retrieved', $result);
        
    } catch (Exception $e) {
        respond(false, 'Exception: ' . $e->getMessage());
    }
}
?>