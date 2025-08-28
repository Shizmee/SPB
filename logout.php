<?php
session_start();

// Store logout message in session before destroying
$logout_message = 'You have been successfully logged out.';

// Destroy all session data
session_destroy();

// Redirect to login page with success message
header('Location: index.php?logout=success');
exit();
?>
