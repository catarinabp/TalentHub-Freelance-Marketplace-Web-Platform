<?php
declare(strict_types=1);

session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    die("You must be logged in to delete a service.");
}

// Check if service ID is provided
if (!isset($_POST['service_id'])) {
    die("Service ID not specified.");
}

// Validate and sanitize service ID
if (!is_numeric($_POST['service_id']) || $_POST['service_id'] <= 0) {
    die("Invalid service ID.");
}

$serviceId = (int)$_POST['service_id'];
$userId = (int)$_SESSION['user_id'];

try {
    // Initialize PDO connection
    $pdo = new PDO('sqlite:database.db');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
    // Check if the logged-in user owns the service and get service image path
    $stmt = $pdo->prepare("SELECT freelancer_id, service_image FROM services WHERE service_id = :service_id");
    $stmt->execute(['service_id' => $serviceId]);
    $service = $stmt->fetch();
    
    if (!$service) {
        die("Service not found.");
    }
    
    if ($service['freelancer_id'] !== $userId) {
        die("You are not authorized to delete this service.");
    }
    
    // Start transaction for data consistency
    $pdo->beginTransaction();
    
    try {
        // Delete related records first (if there are foreign key constraints)
        // This prevents orphaned records in related tables
        
        // Delete orders related to this service (which will cascade to ratings)
        $deleteOrdersStmt = $pdo->prepare("DELETE FROM orders WHERE service_id = :service_id");
        $deleteOrdersStmt->execute(['service_id' => $serviceId]);
        
        // Note: ratings are linked to orders, so deleting orders will handle ratings cleanup
        // if your database has proper foreign key constraints enabled
        
        // Delete the service
        $deleteServiceStmt = $pdo->prepare("DELETE FROM services WHERE service_id = :service_id");
        $deleteServiceStmt->execute(['service_id' => $serviceId]);
        
        // Commit the transaction
        $pdo->commit();
        
        // Clean up service image file if it exists
        if (!empty($service['service_image']) && file_exists($service['service_image'])) {
            unlink($service['service_image']);
        }
        
        // Redirect with success message
        header("Location: searching.html?deleted=1");
        exit();
        
    } catch (PDOException $e) {
        // Rollback transaction on error
        $pdo->rollBack();
        die("Error deleting service: " . $e->getMessage());
    }
    
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>