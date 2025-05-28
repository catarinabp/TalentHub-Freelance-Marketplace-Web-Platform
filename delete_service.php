<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    die("You must be logged in to delete a service.");
}

if (!isset($_POST['service_id'])) {
    die("Service ID not specified.");
}

$db = new SQLite3('database.db');
$serviceId = $_POST['service_id'];

// Check if the logged-in user owns the service
$stmt = $db->prepare("SELECT freelancer_id FROM services WHERE service_id = ?");
$stmt->bindValue(1, $serviceId, SQLITE3_INTEGER);
$result = $stmt->execute()->fetchArray();

if (!$result) {
    die("Service not found.");
}

if ($result['freelancer_id'] != $_SESSION['user_id']) {
    die("You are not authorized to delete this service.");
}

// Delete the service
$deleteStmt = $db->prepare("DELETE FROM services WHERE service_id = ?");
$deleteStmt->bindValue(1, $serviceId, SQLITE3_INTEGER);
$deleteStmt->execute();

header("Location: searching.html?deleted=1"); // or wherever you want to redirect
exit();
?>