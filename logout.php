<?php
session_start();
session_unset();
session_destroy();

// Redirect user to the homepage
header("Location: homepage.html");

exit;
?>