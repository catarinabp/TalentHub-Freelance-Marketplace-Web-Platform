<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    echo "You must be logged in.";
    exit;
}

try {
    $db = new PDO('sqlite:database.db');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $sender_id = $_SESSION['user_id'];
    $receiver_id = $_POST['receiver_id'];
    $content = trim($_POST['content']);

    if (empty($content)) {
        echo "Message cannot be empty.";
        exit;
    }

    $stmt = $db->prepare("INSERT INTO messages (sender_id, receiver_id, content) VALUES (?, ?, ?)");
    $stmt->execute([$sender_id, $receiver_id, $content]);

    echo "Message sent!";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>