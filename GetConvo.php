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

try {
    // First, get all unique users that have conversations with current user
    $stmt = $pdo->prepare("
        SELECT DISTINCT
            CASE 
                WHEN sender_id = ? THEN receiver_id 
                ELSE sender_id 
            END as other_user_id
        FROM messages 
        WHERE sender_id = ? OR receiver_id = ?
    ");
    $stmt->execute([$current_user_id, $current_user_id, $current_user_id]);
    $userIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $conversations = [];
    
    // For each user, get their details and latest message
    foreach ($userIds as $other_user_id) {
        // Get user details
        $userStmt = $pdo->prepare("SELECT username, full_name FROM users WHERE user_id = ?");
        $userStmt->execute([$other_user_id]);
        $userInfo = $userStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$userInfo) continue;
        
        // Get latest message between current user and this user
        $msgStmt = $pdo->prepare("
            SELECT content, timestamp, sender_id 
            FROM messages 
            WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)
            ORDER BY timestamp DESC 
            LIMIT 1
        ");
        $msgStmt->execute([$current_user_id, $other_user_id, $other_user_id, $current_user_id]);
        $lastMessage = $msgStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($lastMessage) {
            $conversations[] = [
                'other_user_id' => $other_user_id,
                'other_username' => $userInfo['username'],
                'other_name' => $userInfo['full_name'],
                'last_message' => $lastMessage['content'],
                'last_message_time' => $lastMessage['timestamp'],
                'last_sender_id' => $lastMessage['sender_id']
            ];
        }
    }
    
    // Sort by timestamp (most recent first)
    usort($conversations, function($a, $b) {
        return strtotime($b['last_message_time']) - strtotime($a['last_message_time']);
    });
    
    echo json_encode([
        'success' => true, 
        'conversations' => $conversations
    ]);
    
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Failed to get conversations: ' . $e->getMessage()]);
}
?>