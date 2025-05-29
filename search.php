<?php
// Database connection (assuming PDO connection is already established)
$pdo = new PDO('sqlite:database.db');
if (!isset($pdo)) {
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

$search = isset($_GET['term']) ? $_GET['term'] : '';
$price = isset($_GET['price']) ? $_GET['price'] : '';

// Build SQL query using parameter binding to prevent SQL injection
$sql = 'SELECT s.title FROM services s WHERE 1=1';
$params = [];

if ($search !== '') {
    $sql .= " AND s.title LIKE ?";
    $params[] = '%' . $search . '%';
}

if ($price !== '') {
    $sql .= " AND s.price <= ?";
    $params[] = $price;
}

$sql .= " ORDER BY s.title ASC";

try {
    $stmt = $pdo->prepare($sql);
    
    for ($i = 0; $i < count($params); $i++) {
        $stmt->bindValue($i + 1, $params[$i]);
    }
    
    $stmt->execute();
    $results = [];
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $results[] = [
            'name' => $row['title']
        ];
    }
    
    // Return JSON-encoded result
    echo json_encode($results);
    
} catch (Exception $e) {
    echo json_encode(['error' => 'Query failed: ' . $e->getMessage()]);
}
?>