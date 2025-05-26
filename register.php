<?php
session_start();

try {
    $db = new PDO('sqlite:database.db');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Validate request method
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: register.html');
        exit;
    }
    
    $full_name = trim($_POST['full_name']);
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    
    // Check if username or email already exists
    $stmt = $db->prepare("SELECT * FROM users WHERE username = :username OR email = :email");
    $stmt->execute([':username' => $username, ':email' => $email]);
    
    if ($stmt->fetch()) {
        header('Location: register.html?error=exists');
        exit;
    }
    
    // Insert new user
    $stmt = $db->prepare("INSERT INTO users (username, email, password_, full_name) VALUES (:username, :email, :password, :full_name)");
    $stmt->execute([
        ':username' => $username,
        ':email' => $email,
        ':password' => $password,
        ':full_name' => $full_name
    ]);
    
    $user_id = $db->lastInsertId();
    
    // Insert user roles
    $roles = ['client'];
    $role_stmt = $db->prepare("INSERT INTO user_roles (user_id, role) VALUES (:user_id, :role)");
    foreach ($roles as $role) {
        $role_stmt->execute([':user_id' => $user_id, ':role' => $role]);
    }
    
    // Auto-login the user after successful registration
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user_id;
    $_SESSION['username'] = $username;
    
    // Redirect to main page
    header('Location: searching.html');
    exit;
    
    } catch (PDOException $e) {
        error_log('Database error: ' . $e->getMessage());
        header('Location: register.html?error=database');
        exit;
    }
?>