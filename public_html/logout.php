<?php
session_start();
session_unset();    // clear all session variables
session_destroy();  // destroy the session entirely

// redirect back to login page
header("Location: login.php");
exit();
?>
