<?php
declare(strict_types=1);

session_start();

try {
    $pdo = new PDO('sqlite:database.db');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die('Database connection failed: ' . $e->getMessage());
}

// Making sure the user is logged in before allowing them to create a service
if (!isset($_SESSION['user_id'])) {
    echo "You must be logged in to create a service.";
    exit;
}

$user_id = (int)$_SESSION['user_id'];

// Function to handle file upload
function handleImageUpload(array $file): ?string {
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null; // No file uploaded
    }
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        echo "Error: File upload failed.";
        return null;
    }
    
    // Check file size (5MB max)
    if ($file['size'] > 5 * 1024 * 1024) {
        echo "Error: File size too large. Maximum 5MB allowed.";
        return null;
    }
    
    // Check file type
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
    $file_type = mime_content_type($file['tmp_name']);
    
    if (!in_array($file_type, $allowed_types)) {
        echo "Error: Only JPG, PNG, and GIF files are allowed.";
        return null;
    }
    
    // Create uploads directory if it doesn't exist
    $upload_dir = 'uploads/services/';
    if (!is_dir($upload_dir)) {
        if (!mkdir($upload_dir, 0755, true)) {
            echo "Error: Could not create upload directory.";
            return null;
        }
    }
    
    // Generate unique filename
    $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('service_') . '.' . $file_extension;
    $filepath = $upload_dir . $filename;
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return $filepath;
    } else {
        echo "Error: Could not save uploaded file.";
        return null;
    }
}

// Function to clean up uploaded file
function cleanupUploadedFile(?string $filepath): void {
    if ($filepath && file_exists($filepath)) {
        unlink($filepath);
    }
}

// Sanitize and validate form inputs
$title = isset($_POST['title']) ? trim($_POST['title']) : '';
$description = isset($_POST['description']) ? trim($_POST['description']) : '';
$about_freelancer = isset($_POST['about_freelancer']) ? trim($_POST['about_freelancer']) : '';
$why_work_with_me = isset($_POST['why_work_with_me']) ? trim($_POST['why_work_with_me']) : '';
$services = isset($_POST['services']) ? trim($_POST['services']) : '';
$features = isset($_POST['features']) ? trim($_POST['features']) : '';

// Validate numeric inputs
$category_id = isset($_POST['category_id']) && is_numeric($_POST['category_id']) ? (int)$_POST['category_id'] : 0;
$price = isset($_POST['price']) && is_numeric($_POST['price']) ? (float)$_POST['price'] : 0.0;
$delivery_time_days = isset($_POST['delivery_time_days']) && is_numeric($_POST['delivery_time_days']) ? (int)$_POST['delivery_time_days'] : 0;

// Handle image upload
$service_image = null;
if (isset($_FILES['service_image'])) {
    $service_image = handleImageUpload($_FILES['service_image']);
    if ($service_image === null && $_FILES['service_image']['error'] !== UPLOAD_ERR_NO_FILE) {
        // Error message already displayed in handleImageUpload function
        exit;
    }
}

// Validate required fields
if (empty($title)) {
    echo "Error: Title is required.";
    cleanupUploadedFile($service_image);
    exit;
}

if (empty($description)) {
    echo "Error: Description is required.";
    cleanupUploadedFile($service_image);
    exit;
}

if ($category_id <= 0) {
    echo "Error: Please select a valid category.";
    cleanupUploadedFile($service_image);
    exit;
}

if ($price <= 0) {
    echo "Error: Price must be greater than 0.";
    cleanupUploadedFile($service_image);
    exit;
}

if ($delivery_time_days <= 0) {
    echo "Error: Delivery time must be at least 1 day.";
    cleanupUploadedFile($service_image);
    exit;
}

try {
    // Using a prepared statement to avoid SQL injection
    $sql = "INSERT INTO services (freelancer_id, title, description, about_freelancer, why_work_with_me, services, features, category_id, price, delivery_time_days, service_image)
            VALUES (:freelancer_id, :title, :description, :about_freelancer, :why_work_with_me, :services, :features, :category_id, :price, :delivery_time_days, :service_image)";
    
    $stmt = $pdo->prepare($sql);
    
    $params = [
        'freelancer_id' => $user_id,
        'title' => $title,
        'description' => $description,
        'about_freelancer' => $about_freelancer,
        'why_work_with_me' => $why_work_with_me,
        'services' => $services,
        'features' => $features,
        'category_id' => $category_id,
        'price' => $price,
        'delivery_time_days' => $delivery_time_days,
        'service_image' => $service_image
    ];
    
    $result = $stmt->execute($params);

    if ($result) {
        header("Location: myprofile.php");
        exit;
    } else {
        echo "Error: Could not create service.";
        cleanupUploadedFile($service_image);
    }
    
} catch (PDOException $e) {
    echo "Database error: " . $e->getMessage();
    cleanupUploadedFile($service_image);
}
?>