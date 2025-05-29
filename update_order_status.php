<?php
session_start();
require_once 'db.php'; // Your database connection file

// Validate CSRF token
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    die(json_encode(['success' => false, 'message' => 'Invalid CSRF token']));
}

// Validate user is logged in and is the freelancer for this order
if (!isset($_SESSION['user_id'])) {
    die(json_encode(['success' => false, 'message' => 'Not logged in']));
}

$orderId = (int)$_POST['order_id'];
$newStatus = $_POST['new_status'] === 'completed' ? 'completed' : 'pending';

try {
    // Verify the current user is the freelancer for this order
    $stmt = $db->prepare("
        UPDATE orders 
        SET status = ?
        WHERE order_id = ? 
        AND freelancer_id = ?
    ");
    $stmt->execute([$newStatus, $orderId, $_SESSION['user_id']]);
    
    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Order not found or you are not the freelancer']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
}