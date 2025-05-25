<?php
session_start();
$db = new SQLite3('talenthub.db');

// Making sure the user is logged in before allowing them to create a service
if (!isset($_SESSION['user_id'])) {
    echo "You must be logged in to create a service.";
    exit;
}

$user_id = $_SESSION['user_id'];

// Only freelancers should be able to post services
$roleStmt = $db->prepare("SELECT role FROM user_roles WHERE user_id = ?");
$roleStmt->bindValue(1, $user_id, SQLITE3_INTEGER);
$roleResult = $roleStmt->execute()->fetchArray(SQLITE3_ASSOC);
if (!$roleResult || $roleResult['role'] !== 'freelancer') {
    echo "Only freelancers can create services.";
    exit;
}

// Grabing form inputs — fallback to empty/default values just in case
$title = $_POST['title'] ?? '';
$description = $_POST['description'] ?? '';
$category_id = $_POST['category_id'] ?? 0;
$price = $_POST['price'] ?? 0;
$delivery_time_days = $_POST['delivery_time_days'] ?? 0;

if ($title && $description && $category_id && $price && $delivery_time_days) {
    // Using a prepared statement to avoid SQL injection
    $stmt = $db->prepare("INSERT INTO services (freelancer_id, title, description, category_id, price, delivery_time_days)
                          VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bindValue(1, $user_id, SQLITE3_INTEGER);
    $stmt->bindValue(2, $title, SQLITE3_TEXT);
    $stmt->bindValue(3, $description, SQLITE3_TEXT);
    $stmt->bindValue(4, $category_id, SQLITE3_INTEGER);
    $stmt->bindValue(5, $price, SQLITE3_FLOAT);
    $stmt->bindValue(6, $delivery_time_days, SQLITE3_INTEGER);
    $result = $stmt->execute();

    if ($result) {
        header("Location: myprofile.php");
        exit;
    } else {
        echo "Error: Could not create service.";
    }
} else {
    echo "Please fill in all fields.";
}
?>