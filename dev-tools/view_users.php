<?php
try {
    $db = new PDO('sqlite:database.db');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Query para ver utilizadores e roles
    $stmt = $db->prepare("
        SELECT u.user_id, u.username, u.email, u.full_name, u.password_, 
               GROUP_CONCAT(ur.role, ', ') as roles
        FROM users u 
        LEFT JOIN user_roles ur ON u.user_id = ur.user_id
        GROUP BY u.user_id, u.username, u.email, u.full_name, u.password_
    ");
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "<h2>Utilizadores na base de dados:</h2>";
    echo "<table border='1'>";
    echo "<tr><th>ID</th><th>Username</th><th>Email</th><th>Nome</th><th>Password</th><th>Roles</th></tr>";
    
    foreach ($users as $user) {
        echo "<tr>";
        echo "<td>" . $user['user_id'] . "</td>";
        echo "<td>" . htmlspecialchars($user['username']) . "</td>";
        echo "<td>" . htmlspecialchars($user['email']) . "</td>";
        echo "<td>" . htmlspecialchars($user['full_name']) . "</td>";
        echo "<td>" . htmlspecialchars($user['password_']) . "</td>";
        echo "<td>" . ($user['roles'] ? htmlspecialchars($user['roles']) : 'Sem roles') . "</td>";
        echo "</tr>";
    }
    echo "</table>";

} catch (PDOException $e) {
    echo "Erro: " . $e->getMessage();
}
?>