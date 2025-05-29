<?php
declare(strict_types=1);
try {
$pdo = new PDO('sqlite:database.db');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
die('Database connection failed: ' . $e->getMessage());
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['username'])) {
$username = trim($_POST['username']);
if (empty($username)) {
echo "Username cannot be empty.";
exit;
 }
if (!preg_match('/^[a-zA-Z0-9_-]+$/', $username)) {
echo "Invalid username format.";
exit;
 }
try {
$pdo->beginTransaction();
$userStmt = $pdo->prepare("SELECT user_id FROM users WHERE username = :username");
$userStmt->execute(['username' => $username]);
$userData = $userStmt->fetch();
if (!$userData) {
echo "User '" . htmlspecialchars($username, ENT_QUOTES, 'UTF-8') . "' not found.";
$pdo->rollBack();
exit;
 }
$userId = (int)$userData['user_id'];
$checkAdminStmt = $pdo->prepare("SELECT 1 FROM user_roles WHERE user_id = :user_id AND role = 'admin'");
$checkAdminStmt->execute(['user_id' => $userId]);
$isAlreadyAdmin = $checkAdminStmt->fetch();
if ($isAlreadyAdmin) {
echo "User '" . htmlspecialchars($username, ENT_QUOTES, 'UTF-8') . "' is already an admin.";
$pdo->rollBack();
exit;
 }
$insertStmt = $pdo->prepare("INSERT INTO user_roles (user_id, role) VALUES (:user_id, 'admin')");
$insertStmt->execute(['user_id' => $userId]);
// Commit transaction
$pdo->commit();
$message = urlencode("User '$username' successfully promoted to admin.");
header("Location: searching.html?admin_promoted=1&message=" . $message);
exit;
 } catch (PDOException $e) {
$pdo->rollBack();
echo "Database error: " . $e->getMessage();
 }
} else {
echo "Invalid request.";
}
?>