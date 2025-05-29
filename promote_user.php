<?php
// Enable strict type checking
declare(strict_types=1);

// Database connection setup
try {
    // Create a new PDO instance for SQLite database
    $pdo = new PDO('sqlite:database.db');
    // Set error mode to throw exceptions
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Set default fetch mode to associative array
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Terminate script if database connection fails
    die('Database connection failed: ' . $e->getMessage());
}

// Check if request method is POST and username is set
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['username'])) {
    // Trim whitespace from username
    $username = trim($_POST['username']);
    
    // Validate username is not empty
    if (empty($username)) {
        echo "Username cannot be empty.";
        exit;
    }
    
    // Validate username format (alphanumeric, underscore, hyphen)
    if (!preg_match('/^[a-zA-Z0-9_-]+$/', $username)) {
        echo "Invalid username format.";
        exit;
    }
    
    try {
        // Begin database transaction
        $pdo->beginTransaction();
        
        // Prepare statement to find user by username
        $userStmt = $pdo->prepare("SELECT user_id FROM users WHERE username = :username");
        $userStmt->execute(['username' => $username]);
        $userData = $userStmt->fetch();
        
        // Check if user exists
        if (!$userData) {
            echo "User '" . htmlspecialchars($username, ENT_QUOTES, 'UTF-8') . "' not found.";
            $pdo->rollBack();
            exit;
        }
        
        // Get user ID from query result
        $userId = (int)$userData['user_id'];
        
        // Check if user is already an admin
        $checkAdminStmt = $pdo->prepare("SELECT 1 FROM user_roles WHERE user_id = :user_id AND role = 'admin'");
        $checkAdminStmt->execute(['user_id' => $userId]);
        $isAlreadyAdmin = $checkAdminStmt->fetch();
        
        // If user is already admin, exit with message
        if ($isAlreadyAdmin) {
            echo "User '" . htmlspecialchars($username, ENT_QUOTES, 'UTF-8') . "' is already an admin.";
            $pdo->rollBack();
            exit;
        }
        
        // Insert new admin role for user
        $insertStmt = $pdo->prepare("INSERT INTO user_roles (user_id, role) VALUES (:user_id, 'admin')");
        $insertStmt->execute(['user_id' => $userId]);
        
        // Commit transaction if everything succeeded
        $pdo->commit();
        
        // Redirect with success message
        $message = urlencode("User '$username' successfully promoted to admin.");
        header("Location: searching.html?admin_promoted=1&message=" . $message);
        exit;
        
    } catch (PDOException $e) {
        // Rollback transaction on error
        $pdo->rollBack();
        echo "Database error: " . $e->getMessage();
    }
} else {
    // Handle invalid request method or missing username
    echo "Invalid request.";
}
?>