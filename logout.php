<?php
// Start or resume the current session
session_start();

// Remove all session variables (clear session data)
session_unset();

// Destroy the entire session (remove session file from server)
session_destroy();

// Redirect user to the homepage
header("Location: homepage.html");

// Ensure no further code is executed after redirect
exit;
?>