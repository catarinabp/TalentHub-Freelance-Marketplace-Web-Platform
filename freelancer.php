<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.html');
    exit;
}

$user_id = $_SESSION['user_id'];
$current_username = $_SESSION['username'];

$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $db = new PDO('sqlite:database.db');
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Sanitize form inputs
        $title = trim($_POST['title'] ?? '');
        $bio = trim($_POST['bio'] ?? '');
        $skills = trim($_POST['skills'] ?? '');
        $languages = trim($_POST['languages'] ?? '');
        $terms = isset($_POST['terms']);
        
        // All fields must be filled and terms accepted
        if (empty($title) || empty($bio) || empty($skills) || empty($languages) || !$terms) {
            $error_message = 'All fields are required and you must accept the terms.';
        } else {
            // Check if user already has the freelancer role
            $roleCheckStmt = $db->prepare("SELECT role FROM user_roles WHERE user_id = ? AND role = 'freelancer'");
            $roleCheckStmt->execute([$user_id]);
            $existingRole = $roleCheckStmt->fetch();
            
            // If not, assign the freelancer role to the user
            if (!$existingRole) {
                $roleInsertStmt = $db->prepare("INSERT INTO user_roles (user_id, role) VALUES (?, 'freelancer')");
                $roleInsertStmt->execute([$user_id]);
            }
            
            // Check if a freelancer profile already exists
            $profileCheckStmt = $db->prepare("SELECT freelancer_id FROM freelancer_profiles WHERE user_id = ?");
            $profileCheckStmt->execute([$user_id]);
            $existingProfile = $profileCheckStmt->fetch();
            
            if ($existingProfile) {
                
                // Update existing profile
                $updateStmt = $db->prepare("
                    UPDATE freelancer_profiles 
                    SET title = ?, bio = ?, skills = ?, languages = ?, updated_at = CURRENT_TIMESTAMP 
                    WHERE user_id = ?
                ");
                $updateStmt->execute([$title, $bio, $skills, $languages, $user_id]);
            
            } else {
                
                // Insert new profile
                $insertStmt = $db->prepare("
                    INSERT INTO freelancer_profiles (user_id, title, bio, skills, languages, created_at, updated_at) 
                    VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
                ");
                $insertStmt->execute([$user_id, $title, $bio, $skills, $languages]);
            }
            
            $success_message = 'Congratulations! You are now a seller on TalentHub.';
            
            header("refresh:2;url=myprofile.php");
        }
        
    } catch (PDOException $e) {
        error_log('Database error: ' . $e->getMessage());
        $error_message = 'Database error occurred. Please try again later.';
    }
}

try {
    $db = new PDO('sqlite:database.db');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $profileStmt = $db->prepare("SELECT title, bio, skills, languages FROM freelancer_profiles WHERE user_id = ?");
    $profileStmt->execute([$user_id]);
    $existingProfile = $profileStmt->fetch(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    error_log('Database error: ' . $e->getMessage());
    $existingProfile = null;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta charset="utf-8" />
    <title>Become a Seller – TalentHub</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Newsreader:ital,opsz,wght@0,6..72,200..800;1,6..72,200..800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Work+Sans:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/freelancer.css">
    <link rel="stylesheet" href="css/header.css">
</head>
<body>
    <!-- Header Section -->
    <header class="header">
        <div class="container">
            <div class="header-content">
                <a href="homepage.html" class="logo">TalentHub</a>
                <button class="mobile-menu-toggle" onclick="toggleMobileMenu()">☰</button>
                <nav class="nav-links" id="navLinks">
                    <a href="searching.html" class="nav-link">Find Talent</a>
                    <a href="" class="nav-link">Become a Seller</a>
                    <a href="myprofile.php" class="nav-link">My profile</a>
                    <a href="login.html" class="nav-link login-btn">Log in</a>
                </nav>
            </div>
        </div>
    </header>

    <div class="page-heading">
        <div class="text-wrapper">Become a Seller</div>
        <svg class="divider" width="100%" height="2" viewBox="0 0 1256 2" fill="none" xmlns="http://www.w3.org/2000/svg">
            <rect width="1256" height="2" fill="#E0E0E0"/>
        </svg>

        <div class="user-info">
            <h3>Welcome, <?= htmlspecialchars($current_username) ?>!</h3>
            <p>Complete the form below to become a seller on TalentHub</p>
        </div>

        <form class="seller-form" method="POST">
            <?php if ($success_message): ?>
                <div class="success-message">
                    <?= htmlspecialchars($success_message) ?>
                    <br><small>Redirecting to your profile...</small>
                </div>
            <?php endif; ?>
            
            <?php if ($error_message): ?>
                <div class="error-message">
                    <?= htmlspecialchars($error_message) ?>
                </div>
            <?php endif; ?>
            
            <div class="form-group">
                <label for="title">Professional Title</label>
                <input type="text" id="title" name="title" 
                       value="<?= htmlspecialchars($existingProfile['title'] ?? '') ?>"
                       placeholder="e.g., Web Developer, Logo Designer" required />
            </div>
            
            <div class="form-group">
                <label for="bio">Short Bio</label>
                <textarea id="bio" name="bio" placeholder="Tell us about yourself..." required><?= htmlspecialchars($existingProfile['bio'] ?? '') ?></textarea>
            </div>
            
            <div class="form-group">
                <label for="skills">Skills</label>
                <input type="text" id="skills" name="skills" 
                       value="<?= htmlspecialchars($existingProfile['skills'] ?? '') ?>"
                       placeholder="e.g., HTML, CSS, Photoshop" required />
            </div>
            
            <div class="form-group">
                <label for="languages">Languages Spoken</label>
                <input type="text" id="languages" name="languages" 
                       value="<?= htmlspecialchars($existingProfile['languages'] ?? '') ?>"
                       placeholder="e.g., English, Portuguese" required />
            </div>
            
            <div class="form-group checkbox-group">
                <input type="checkbox" id="terms" name="terms" required />
                <label for="terms">I agree to the platform's <a href="terms.html" style="color: #8a7a7a;">Terms and Conditions</a></label>
            </div>
            
            <button type="submit">
                <?= $existingProfile ? 'Update Seller Profile' : 'Become a Seller' ?>
            </button>
        </form>
    </div>

    <script>
        function toggleMobileMenu() {
            const navLinks = document.getElementById('navLinks');
            navLinks.classList.toggle('active');
        }
    </script>
</body>
</html>