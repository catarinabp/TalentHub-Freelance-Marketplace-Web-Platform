<?php
header('Content-Type: application/json');
try {
  $db = new SQLite3('database.db');
} catch (Exception $e) {
  echo json_encode([]);
  exit;
}

$search = isset($_GET['term']) ? $_GET['term'] : '';
$category = isset($_GET['category']) ? $_GET['category'] : '';
$price = isset($_GET['price']) ? $_GET['price'] : '';

$sql = '
    SELECT s.*, c.name as category_name
    FROM services s
    JOIN categories c ON s.category_id = c.category_id
    WHERE 1=1
';

$params = [];

if ($search !== '') {
  $sql .= " AND s.title LIKE :search";
  $params[':search'] = '%' . $search . '%';
}

if ($category !== '') {
  $sql .= " AND c.name = :category";
  $params[':category'] = $category;
}

if ($price !== '') {
  // Assuming price is max price filter
  $sql .= " AND s.price <= :price";
  $params[':price'] = $price;
}

$stmt = $db->prepare($sql);
foreach ($params as $key => $value) {
  $stmt->bindValue($key, $value);
}

$results = [];
$result = $stmt->execute();
while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
  $results[] = [
    'name' => $row['title'],
    'category' => $row['category_name'],  // note this changed to alias
    'price' => $row['price']
  ];
}

echo json_encode($results);
?>

