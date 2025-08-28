<?php
session_start();

echo "<h2>Session Test</h2>";
echo "<p>Session ID: " . session_id() . "</p>";
echo "<p>Session Status: " . (session_status() == PHP_SESSION_ACTIVE ? 'Active' : 'Inactive') . "</p>";

echo "<h3>Session Data:</h3>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

echo "<h3>Session Configuration:</h3>";
echo "<p>Session Save Path: " . session_save_path() . "</p>";
echo "<p>Session Name: " . session_name() . "</p>";
echo "<p>Session Cookie Params:</p>";
echo "<pre>";
print_r(session_get_cookie_params());
echo "</pre>";

echo "<h3>Actions:</h3>";
echo "<p><a href='force_logout.php'>Force Logout</a></p>";
echo "<p><a href='index.php'>Go to Login</a></p>";
echo "<p><a href='dashboard.php'>Go to Dashboard</a></p>";
?>
