<?php
try {
    $db = new PDO('sqlite:database.db');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $full_name = trim($_POST['full_name']);
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $stmt = $db->prepare("SELECT * FROM users WHERE username = :username OR email = :email");
    $stmt->execute([':username' => $username, ':email' => $email]);

    if ($stmt->fetch()) {
        echo "Username or email already exists.";
        exit;
    }

    $stmt = $db->prepare("INSERT INTO users (username, email, password_, full_name) VALUES (:username, :email, :password, :full_name)");
    $stmt->execute([
        ':username' => $username,
        ':email' => $email,
        ':password' => $password,
        ':full_name' => $full_name
    ]);

    $user_id = $db->lastInsertId();

    $roles = ['client', 'freelancer'];
    $role_stmt = $db->prepare("INSERT INTO user_roles (user_id, role) VALUES (:user_id, :role)");

    foreach ($roles as $role) {
        $role_stmt->execute([':user_id' => $user_id, ':role' => $role]);
    }

    echo "Account created successfully! <a href='searching.html'>Go to main page</a>";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>