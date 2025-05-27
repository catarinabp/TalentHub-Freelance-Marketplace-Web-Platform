<?php
session_start();
$db = new SQLite3('database.db');
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$db->exec("
    CREATE TABLE IF NOT EXISTS orders (
        order_id INTEGER PRIMARY KEY AUTOINCREMENT,
        client_id INTEGER NOT NULL,
        freelancer_id INTEGER NOT NULL,
        service_id INTEGER NOT NULL,
        status TEXT DEFAULT 'pending',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (client_id) REFERENCES users(user_id),
        FOREIGN KEY (freelancer_id) REFERENCES users(user_id),
        FOREIGN KEY (service_id) REFERENCES services(service_id)
    )
");

if (isset($_POST['service_id'])) {
    $serviceId = intval($_POST['service_id']);
} elseif (isset($_GET['service_id'])) {
    $serviceId = intval($_GET['service_id']);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['service_id'])) {
    $serviceId = intval($_POST['service_id']);

    $stmt = $db->prepare("SELECT freelancer_id FROM services WHERE service_id = ?");
    $stmt->bindValue(1, $serviceId, SQLITE3_INTEGER);
    $result = $stmt->execute()->fetchArray();
    
    if ($result) {
        $freelancerId = $result['freelancer_id'];
        
        $clientId = $_SESSION['user_id'];

        $stmt = $db->prepare("
            INSERT INTO orders (client_id, freelancer_id, service_id)
            VALUES (?, ?, ?)
        ");
        $stmt->bindValue(1, $clientId, SQLITE3_INTEGER);
        $stmt->bindValue(2, $freelancerId, SQLITE3_INTEGER);
        $stmt->bindValue(3, $serviceId, SQLITE3_INTEGER);
        
        if ($stmt->execute()) {
            echo "✅ Purchase confirmed! You can now track your order.";
            echo '<br><a href="searching.html">Go back to the searching</a>';
        } else {
            echo "❌ Error creating order.";
        }
    } else {
        echo "❌ Service not found.";
    }
} else {
    echo "❌ Invalid request.";
}
?>