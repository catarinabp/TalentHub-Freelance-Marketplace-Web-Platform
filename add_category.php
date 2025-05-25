// Description: This script adds a new category to the database.

<?php
$db = new SQLite3('database.db');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['category'])) {
    $category = $_POST['category'];

    $stmt = $db->prepare("INSERT INTO categories (name) VALUES (?)");
    $stmt->bindValue(1, $category, SQLITE3_TEXT);

    if ($stmt->execute()) {
        echo "Category '$category' added successfully.";
    } else {
        echo "Failed to add category.";
    }
} else {
    echo "Invalid request.";
}
?>