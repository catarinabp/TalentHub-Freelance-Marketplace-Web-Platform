<?php
$db = new SQLite3('database.db');
    
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['username'])) {
    $username = trim($_POST['username']);
    
    if (empty($username)) {
        echo "Username cannot be empty.";
        exit;
    }
    
    $userStmt = $db->prepare("SELECT user_id FROM users WHERE username = ?");
    $userStmt->bindValue(1, $username, SQLITE3_TEXT);
    $userResult = $userStmt->execute();
    $userData = $userResult->fetchArray(SQLITE3_ASSOC);
    $userStmt->close();
    
    if (!$userData) {
        echo "User '$username' not found.";
        exit;
    }
    
    $userId = $userData['user_id'];
    
    $checkAdminStmt = $db->prepare("SELECT 1 FROM user_roles WHERE user_id = ? AND role = 'admin'");
    $checkAdminStmt->bindValue(1, $userId, SQLITE3_INTEGER);
    $adminResult = $checkAdminStmt->execute();
    $isAlreadyAdmin = $adminResult->fetchArray();
    $checkAdminStmt->close();
    
    if ($isAlreadyAdmin) {
        echo "User '$username' is already an admin.";
        exit;
    }
    
    $insertStmt = $db->prepare("INSERT INTO user_roles (user_id, role) VALUES (?, 'admin')");
    $insertStmt->bindValue(1, $userId, SQLITE3_INTEGER);
    $insertStmt->execute();
    $insertStmt->close();
    
    echo "User '$username' successfully promoted to admin.";
    
} else {
    echo "Invalid request.";
}

$db->close();
?>