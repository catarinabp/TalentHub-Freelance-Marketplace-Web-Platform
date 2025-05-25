<?php
header('Content-Type: application/json');

try {
    $db = new SQLite3('database.db');
} catch (Exception $e) {
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

$search = isset($_GET['term']) ? $_GET['term'] : '';
$price = isset($_GET['price']) ? $_GET['price'] : '';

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
    $stmt = $db->prepare($sql);
    
    for ($i = 0; $i < count($params); $i++) {
        $stmt->bindValue($i + 1, $params[$i]);
    }
    
    $result = $stmt->execute();
    $results = [];
    
    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $results[] = [
            'name' => $row['title']
        ];
    }
    
    echo json_encode($results);
    
} catch (Exception $e) {
    echo json_encode(['error' => 'Query failed: ' . $e->getMessage()]);
}
?>