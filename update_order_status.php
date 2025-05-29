<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit;
}

// Simple database connection (adjust to your existing setup)
$db = new PDO('sqlite:database.db');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$orderId = (int)$_POST['order_id'];
$newStatus = 'completed'; // We only allow marking as completed

try {
    // Verify the current user is the freelancer for this order
    $stmt = $db->prepare("
        SELECT o.order_id 
        FROM orders o
        JOIN services s ON o.service_id = s.service_id
        WHERE o.order_id = ? AND s.freelancer_id = ?
    ");
    $stmt->execute([$orderId, $_SESSION['user_id']]);
    
    if ($stmt->fetch()) {
        // Update order status
        $updateStmt = $db->prepare("UPDATE orders SET status = ? WHERE order_id = ?");
        $updateStmt->execute([$newStatus, $orderId]);
        
        // Redirect back with success message
        $_SESSION['message'] = "Order marked as completed successfully!";
    } else {
        $_SESSION['error'] = "Order not found or you are not the freelancer";
    }
    
} catch (PDOException $e) {
    $_SESSION['error'] = "Database error occurred";
}

// Redirect back to the profile page
header("Location: myprofile.php");
exit;