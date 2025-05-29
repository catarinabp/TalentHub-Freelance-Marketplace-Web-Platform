<?php
session_start();
$db = new SQLite3('database.db');

// Making sure the user is logged in before allowing them to create a service
if (!isset($_SESSION['user_id'])) {
    echo "You must be logged in to create a service.";
    exit;
}

$user_id = $_SESSION['user_id'];

// Function to handle file upload
function handleImageUpload($file) {
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null; // No file uploaded
    }
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return false; // Upload error
    }
    
    // Check file size (5MB max)
    if ($file['size'] > 5 * 1024 * 1024) {
        echo "Error: File size too large. Maximum 5MB allowed.";
        return false;
    }
    
    // Check file type
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
    $file_type = mime_content_type($file['tmp_name']);
    
    if (!in_array($file_type, $allowed_types)) {
        echo "Error: Only JPG, PNG, and GIF files are allowed.";
        return false;
    }
    
    // Create uploads directory if it doesn't exist
    $upload_dir = 'uploads/services/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // Generate unique filename
    $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('service_') . '.' . $file_extension;
    $filepath = $upload_dir . $filename;
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return $filepath;
    } else {
        return false;
    }
}

// Grabbing form inputs — fallback to empty/default values just in case
$title = $_POST['title'] ?? '';
$description = $_POST['description'] ?? '';
$about_freelancer = $_POST['about_freelancer'] ?? '';
$why_work_with_me = $_POST['why_work_with_me'] ?? '';
$services = $_POST['services'] ?? '';
$features = $_POST['features'] ?? '';
$category_id = $_POST['category_id'] ?? 0;
$price = $_POST['price'] ?? 0;
$delivery_time_days = $_POST['delivery_time_days'] ?? 0;

// Handle image upload
$service_image = null;
if (isset($_FILES['service_image'])) {
    $upload_result = handleImageUpload($_FILES['service_image']);
    if ($upload_result === false) {
        // Error message already displayed in handleImageUpload function
        exit;
    }
    $service_image = $upload_result;
}

// Validate required fields
if ($title && $description && $category_id && $price && $delivery_time_days) {
    // Using a prepared statement to avoid SQL injection
    $stmt = $db->prepare("INSERT INTO services (freelancer_id, title, description, about_freelancer, why_work_with_me, services, features, category_id, price, delivery_time_days, service_image)
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bindValue(1, $user_id, SQLITE3_INTEGER);
    $stmt->bindValue(2, $title, SQLITE3_TEXT);
    $stmt->bindValue(3, $description, SQLITE3_TEXT);
    $stmt->bindValue(4, $about_freelancer, SQLITE3_TEXT);
    $stmt->bindValue(5, $why_work_with_me, SQLITE3_TEXT);
    $stmt->bindValue(6, $services, SQLITE3_TEXT);
    $stmt->bindValue(7, $features, SQLITE3_TEXT);
    $stmt->bindValue(8, $category_id, SQLITE3_INTEGER);
    $stmt->bindValue(9, $price, SQLITE3_FLOAT);
    $stmt->bindValue(10, $delivery_time_days, SQLITE3_INTEGER);
    $stmt->bindValue(11, $service_image, SQLITE3_TEXT);
    
    $result = $stmt->execute();

    if ($result) {
        header("Location: myprofile.php");
        exit;
    } else {
        echo "Error: Could not create service.";
        // If there was an uploaded image and database insert failed, clean up the file
        if ($service_image && file_exists($service_image)) {
            unlink($service_image);
        }
    }
} else {
    echo "Please fill in all required fields (Title, Description, Category, Price, and Delivery Time).";
    // Clean up uploaded file if validation failed
    if ($service_image && file_exists($service_image)) {
        unlink($service_image);
    }
}
?>