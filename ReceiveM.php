<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    echo "You must be logged in.";
    exit;
}

try {
    $db = new PDO('sqlite:database.db');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $user_id = $_SESSION['user_id'];
    $other_user_id = $_GET['other_user_id'];

    $stmt = $db->prepare("SELECT * FROM messages WHERE 
        (sender_id = :user AND receiver_id = :other) OR 
        (sender_id = :other AND receiver_id = :user)
        ORDER BY timestamp ASC");

    $stmt->execute([
        ':user' => $user_id,
        ':other' => $other_user_id
    ]);

    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($messages);
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>