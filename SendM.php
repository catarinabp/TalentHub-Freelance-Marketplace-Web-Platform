<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

try {
    $pdo = new PDO('sqlite:database.db');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database connection failed']);
    exit;
}

// Handle only POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sender_id = $_SESSION['user_id']; // ID of the currently logged-in user
    $receiver_id = filter_input(INPUT_POST, 'receiver_id', FILTER_VALIDATE_INT); // Validate receiver ID
    $content = trim($_POST['content'] ?? '');

    // Validate input
    if (!$receiver_id || empty($content)) {
        echo json_encode(['success' => false, 'error' => 'Invalid input']);
        exit;
    }

    // Check if the receiver exists in the database
    $stmt = $pdo->prepare("SELECT user_id FROM users WHERE user_id = ?");
    $stmt->execute([$receiver_id]);
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'error' => 'Receiver not found']);
        exit;
    }

    // Insert message into the messages table
    try {
        $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, content) VALUES (?, ?, ?)");
        $stmt->execute([$sender_id, $receiver_id, $content]);

        // Return success response with message ID and timestamp
        echo json_encode([
            'success' => true,
            'message_id' => $pdo->lastInsertId(),
            'timestamp' => date('Y-m-d H:i:s')
        ]);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'error' => 'Failed to send message']);
    }

} else {
    // Reject non-POST requests
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
}
?>