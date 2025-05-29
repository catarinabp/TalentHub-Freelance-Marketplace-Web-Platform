<?php
declare(strict_types=1);

session_start();

if (!isset($_SESSION['user_id'])) {
    die("You must be logged in to delete a service.");
}

if (!isset($_POST['service_id'])) {
    die("Service ID not specified.");
}

// Validate service ID
if (!is_numeric($_POST['service_id']) || $_POST['service_id'] <= 0) {
    die("Invalid service ID.");
}

$serviceId = (int)$_POST['service_id'];
$userId = (int)$_SESSION['user_id'];

try {
    $pdo = new PDO('sqlite:database.db');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
    // Get service details to verify ownership and get image path
    $stmt = $pdo->prepare("SELECT freelancer_id, service_image FROM services WHERE service_id = :service_id");
    $stmt->execute(['service_id' => $serviceId]);
    $service = $stmt->fetch();
    
    if (!$service) {
        die("Service not found.");
    }
    
    // Make sure user owns this service
    if ($service['freelancer_id'] !== $userId) {
        die("You are not allowed to delete this service.");
    }
    
    $pdo->beginTransaction();
    
    try {
        // Delete orders linked to this service
        $deleteOrdersStmt = $pdo->prepare("DELETE FROM orders WHERE service_id = :service_id");
        $deleteOrdersStmt->execute(['service_id' => $serviceId]);
        
        // Delete the service itself
        $deleteServiceStmt = $pdo->prepare("DELETE FROM services WHERE service_id = :service_id");
        $deleteServiceStmt->execute(['service_id' => $serviceId]);
        
        $pdo->commit();
        
        // Remove service image file if it exists
        if (!empty($service['service_image']) && file_exists($service['service_image'])) {
            unlink($service['service_image']);
        }
        
        // Redirect to search page with success flag
        header("Location: searching.html?deleted=1");
        exit();
        
    } catch (PDOException $e) {
        // Roll back if something goes wrong
        $pdo->rollBack();
        die("Failed to delete service: " . $e->getMessage());
    }
    
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>