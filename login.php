<?php
session_start();

try {
    $db = new PDO('sqlite:database.db');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: login.html');
        exit;
    }

    // Get and sanitize user input from POST request
    $email = trim($_POST['email']); // Trim whitespace around email
    $password = $_POST['password']; // Password is taken as-is (should be hashed)

    // Prepare a SQL statement to safely query user by email (prevents SQL injection)
    $stmt = $db->prepare("SELECT * FROM users WHERE email = :email");
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // Verify the user exists and the submitted password matches the hashed password in DB
    if ($user && password_verify($password, $user['password_'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['username'] = $user['username'];
        header('Location: homepage.html');
        exit;
    } else {
        header('Location: login.html?error=invalid');
        exit;
    }

} catch (PDOException $e) {
        // Log database errors to server logs (does not expose errors to users)
    error_log('Database error: ' . $e->getMessage());
    
    header('Location: login.html?error=database');
    exit;
}
?>