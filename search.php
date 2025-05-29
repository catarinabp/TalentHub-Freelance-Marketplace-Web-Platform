<?php
$pdo = new PDO('sqlite:database.db');

if (!isset($pdo)) {
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

// Retrieve 'term' and 'price' parameters from the GET request for filtering search results
$search = isset($_GET['term']) ? $_GET['term'] : '';
$price = isset($_GET['price']) ? $_GET['price'] : '';

// Initialize the base SQL query to select service titles, with a dummy condition (1=1) for easy concatenation
$sql = 'SELECT s.title FROM services s WHERE 1=1';
$params = [];

// If a search term is provided, add a LIKE condition to filter titles containing the term
if ($search !== '') {
    $sql .= " AND s.title LIKE ?";
    $params[] = '%' . $search . '%';
}

// If a price filter is provided, add a condition to select services with price less than or equal to it
if ($price !== '') {
    $sql .= " AND s.price <= ?";
    $params[] = $price;
}

// Order the results alphabetically by title
$sql .= " ORDER BY s.title ASC";

try {
    $stmt = $pdo->prepare($sql);

    // Bind each parameter in the $params array to the corresponding placeholder in the SQL statement
    for ($i = 0; $i < count($params); $i++) {
        $stmt->bindValue($i + 1, $params[$i]);
    }

    // Execute the prepared statement with the bound parameters
    $stmt->execute();
    $results = []; 

    // Fetch each matching row as an associative array
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        // Append the title to the results array under the key 'name'
        $results[] = [
            'name' => $row['title']
        ];
    }

    // Output the results as a JSON array
    echo json_encode($results);

} catch (Exception $e) {
    // If any exception occurs (e.g. SQL error), return a JSON error message with the exception details
    echo json_encode(['error' => 'Query failed: ' . $e->getMessage()]);
}
?>