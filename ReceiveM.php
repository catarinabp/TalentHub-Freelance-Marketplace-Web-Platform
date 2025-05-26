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

$current_user_id = $_SESSION['user_id'];

// Sanitize and validate the user_id from GET request
$other_user_id = filter_input(INPUT_GET, 'user_id', FILTER_VALIDATE_INT);

if (!$other_user_id) {
    echo json_encode(['success' => false, 'error' => 'Invalid user ID']);
    exit;
}

try {
    // Fetch all messages between the two users (in both directions), sorted by time
    // Using prepared statements prevents SQL injection
    $stmt = $pdo->prepare("
        SELECT m.*, 
               u.username as sender_username,
               u.full_name as sender_name
        FROM messages m 
        JOIN users u ON m.sender_id = u.user_id 
        WHERE (m.sender_id = ? AND m.receiver_id = ?) 
           OR (m.sender_id = ? AND m.receiver_id = ?)
        ORDER BY m.timestamp ASC
    ");
    $stmt->execute([$current_user_id, $other_user_id, $other_user_id, $current_user_id]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $pdo->prepare("SELECT username, full_name FROM users WHERE user_id = ?");
    $stmt->execute([$other_user_id]);
    $other_user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Return full response as JSON
    echo json_encode([
        'success' => true, 
        'messages' => $messages,
        'other_user' => $other_user,
        'current_user_id' => $current_user_id
    ]);
    
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Failed to get messages']);
}
?>