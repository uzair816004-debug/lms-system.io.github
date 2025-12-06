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
    case 'generate':
        generateSalary();
        break;
    case 'mark_paid':
        markAsPaid();
        break;
    default:
        respond(false, 'Invalid action');
}

function generateSalary() {
    global $conn;
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    $worker_id = intval($input['worker_id'] ?? 0);
    $month = $input['month'] ?? date('Y-m');
    
    if ($worker_id == 0) {
        respond(false, 'Please select a worker');
    }
    
    // Get worker base salary
    $query = "SELECT base_salary FROM workers WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $worker_id);
    $stmt->execute();
    $worker = $stmt->get_result()->fetch_assoc();
    
    if (!$worker) {
        respond(false, 'Worker not found');
    }
    
    $base_salary = $worker['base_salary'];
    $monthDate = $month . '-01';
    
    // Check if already generated
    $query = "SELECT id FROM salary WHERE worker_id = ? AND DATE_FORMAT(month, '%Y-%m') = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("is", $worker_id, $month);
    $stmt->execute();
    
    if ($stmt->get_result()->num_rows > 0) {
        respond(false, 'Salary already generated for this month');
    }
    
    // Calculate overtime from attendance
    $query = "SELECT COALESCE(SUM(working_hours), 0) as total_hours FROM attendance 
              WHERE worker_id = ? AND DATE_FORMAT(date, '%Y-%m') = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("is", $worker_id, $month);
    $stmt->execute();
    $attendance = $stmt->get_result()->fetch_assoc();
    
    $total_hours = $attendance['total_hours'];
    $standard_hours = 26 * 8; // 26 working days, 8 hours each
    $overtime_hours = max(0, $total_hours - $standard_hours);
    $overtime_rate = $base_salary / 208; // Monthly hours (26 days * 8 hours)
    $overtime_amount = $overtime_hours * $overtime_rate;
    
    $bonus = 0; // Can be set manually later
    $deduction = 0; // Can be set manually later
    $net_salary = $base_salary + $overtime_amount + $bonus - $deduction;
    $status = 'pending';
    
    // Insert salary record
    $query = "INSERT INTO salary (worker_id, month, base_salary, overtime_hours, overtime_rate, bonus, deduction, net_salary, status) 
              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("isddiddds", $worker_id, $monthDate, $base_salary, $overtime_hours, $overtime_rate, $bonus, $deduction, $net_salary, $status);
    
    if ($stmt->execute()) {
        logActivity($_SESSION['user_id'], 'Salary Generated', "Worker ID: $worker_id, Month: $month");
        respond(true, 'Salary generated successfully', [
            'net_salary' => $net_salary,
            'overtime_hours' => $overtime_hours,
            'overtime_amount' => $overtime_amount
        ]);
    } else {
        respond(false, 'Failed to generate salary');
    }
}

function markAsPaid() {
    global $conn;
    
    $input = json_decode(file_get_contents('php://input'), true);
    $salary_id = intval($input['id'] ?? 0);
    
    $query = "UPDATE salary SET status = 'paid', payment_date = CURDATE() WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $salary_id);
    
    if ($stmt->execute()) {
        logActivity($_SESSION['user_id'], 'Salary Marked as Paid', "Salary ID: $salary_id");
        respond(true, 'Salary marked as paid');
    } else {
        respond(false, 'Failed to update salary');
    }
}
?>