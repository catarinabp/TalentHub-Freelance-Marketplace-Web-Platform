<?php
$db = new SQLite3('database.db');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['username'])) {
    $username = $_POST['username'];

    $stmt = $db->prepare("UPDATE users SET role = 'admin' WHERE username = ?");
    $stmt->bindValue(1, $username, SQLITE3_TEXT);
    $result = $stmt->execute();

    if ($db->changes() > 0) {
        echo "User '$username' promoted to admin.";
    } else {
        echo "User '$username' not found or already an admin.";
    }
} else {
    echo "Invalid request.";
}
?>