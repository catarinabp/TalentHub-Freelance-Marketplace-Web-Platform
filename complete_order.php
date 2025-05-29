<?php
session_start();
require_once 'db_connection.php'; // Your database connection file

if (!isset($_SESSION['user_id'])) {
    header('HTTP/1.1 401 Unauthorized');
    die(json_encode(['error' => 'Not logged in']));
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('HTTP/1.1 405 Method Not Allowed');
    die(json_encode(['error' => 'Invalid request method']));
}

$data = json_decode(file_get_contents('php://input'), true);
$order_id = $data['order_id'] ?? null;
$freelancer_id = $_SESSION['user_id'];

if (!$order_id) {
    header('HTTP/1.1 400 Bad Request');
    die(json_encode(['error' => 'Order ID required']));
}

try {
    // Verify the order belongs to this freelancer
    
    $stmt = $db->prepare("
        SELECT o.order_id, o.client_id, o.service_id, s.title 
        FROM orders o
        JOIN services s ON o.service_id = s.service_id
        WHERE o.order_id = ? AND s.freelancer_id = ? AND o.status != 'completed'
    ");
    $stmt->execute([$order_id, $freelancer_id]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        header('HTTP/1.1 404 Not Found');
        die(json_encode(['error' => 'Order not found or already completed']));
    }

    // Begin transaction
    $db->beginTransaction();

    // 1. Update order status (REMOVED `completed_at`)
    $updateStmt = $db->prepare("
        UPDATE orders 
        SET status = 'completed'  <!-- Only update status, no timestamp -->
        WHERE order_id = ?
    ");
    $updateStmt->execute([$order_id]);

    // 2. Send notification to client
    $messageStmt = $db->prepare("
        INSERT INTO messages (sender_id, receiver_id, content, is_notification)
        VALUES (?, ?, ?, TRUE)
    ");
    $messageContent = "Your order for '{$order['title']}' has been completed!";
    $messageStmt->execute([$freelancer_id, $order['client_id'], $messageContent]);

    $db->commit();

    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    $db->rollBack();
    header('HTTP/1.1 500 Internal Server Error');
    die(json_encode(['error' => 'Database error: ' . $e->getMessage()]));
}