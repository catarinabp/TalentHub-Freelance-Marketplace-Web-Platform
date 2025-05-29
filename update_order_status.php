<?php
header('Content-Type: application/json');
session_start();

require_once 'db.php'; // Your database connection file

// Validate user is logged in
if (!isset($_SESSION['user_id'])) {
    die(json_encode(['success' => false, 'message' => 'Not logged in']));
}

// Validate CSRF token
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    die(json_encode(['success' => false, 'message' => 'Invalid CSRF token']));
}

$orderId = (int)$_POST['order_id'];
$newStatus = $_POST['new_status'] === 'completed' ? 'completed' : 'pending';

try {
    // Begin transaction
    $db->beginTransaction();
    
    // Get order details and verify the current user is the freelancer for this order
    $stmt = $db->prepare("
        SELECT o.order_id, o.client_id, o.status, s.title, s.freelancer_id
        FROM orders o
        JOIN services s ON o.service_id = s.service_id
        WHERE o.order_id = ? AND s.freelancer_id = ?
    ");
    $stmt->execute([$orderId, $_SESSION['user_id']]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        $db->rollBack();
        die(json_encode(['success' => false, 'message' => 'Order not found or you are not the freelancer']));
    }
    
    // Update order status
    $updateStmt = $db->prepare("
        UPDATE orders 
        SET status = ?
        WHERE order_id = ?
    ");
    $updateStmt->execute([$newStatus, $orderId]);
    
    // If marking as completed, send notification to client
    if ($newStatus === 'completed' && $order['status'] !== 'completed') {
        $messageStmt = $db->prepare("
            INSERT INTO messages (sender_id, receiver_id, content, is_notification)
            VALUES (?, ?, ?, TRUE)
        ");
        $messageContent = "Your order for '{$order['title']}' has been completed!";
        $messageStmt->execute([$_SESSION['user_id'], $order['client_id'], $messageContent]);
    }
    
    $db->commit();
    
    if ($updateStmt->rowCount() > 0) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'No changes made']);
    }
    
} catch (PDOException $e) {
    $db->rollBack();
    echo json_encode(['success' => false, 'message' => 'Database error']);
}