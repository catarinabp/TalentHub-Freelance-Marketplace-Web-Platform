<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

// Connect to the database using PDO
try {
    $pdo = new PDO('sqlite:database.db');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database connection failed']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sender_id = $_SESSION['user_id'];

    // Sanitize and validate input: : o receiver_id deve ser um inteiro e o conteúdo não deve estar vazio
    $receiver_id = filter_input(INPUT_POST, 'receiver_id', FILTER_VALIDATE_INT);
    $content = trim($_POST['content'] ?? '');
    
    if (!$receiver_id || empty($content)) {
        echo json_encode(['success' => false, 'error' => 'Invalid input']);
        exit;
    }
    
    // Verifica se o utilizador de destino existe (para evitar envio fantasma)
    $stmt = $pdo->prepare("SELECT user_id FROM users WHERE user_id = ?");
    $stmt->execute([$receiver_id]);
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'error' => 'Receiver not found']);
        exit;
    }
    
    try {
        $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, content) VALUES (?, ?, ?)");
        $stmt->execute([$sender_id, $receiver_id, $content]);
        
        echo json_encode([
            'success' => true, 
            'message_id' => $pdo->lastInsertId(),
            'timestamp' => date('Y-m-d H:i:s')
        ]);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'error' => 'Failed to send message']);
    }

    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    }
?>