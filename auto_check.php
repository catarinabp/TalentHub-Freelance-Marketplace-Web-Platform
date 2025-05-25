// Description: This script checks if the user is authenticated and returns a JSON response.
// If the user is authenticated, it returns `{"authenticated": true}`; otherwise, it returns `{"authenticated": false}`.

<?php
session_start();
header('Content-Type: application/json');

if (isset($_SESSION['user_id'])) {
    echo json_encode(['authenticated' => true]);
} else {
    echo json_encode(['authenticated' => false]);
}
exit;
?>