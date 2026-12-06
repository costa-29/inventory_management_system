<?php
require_once 'config.php';

if (!isLoggedIn() || !isAdmin()) {
    setFlash('Access denied', 'danger');
    header('Location: dashboard.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $conn = getConnection();
    
    $username = $conn->real_escape_string($_POST['username']);
    $password = md5($_POST['password']);
    $full_name = $conn->real_escape_string($_POST['full_name']);
    $role = $conn->real_escape_string($_POST['role']);
    
    // Check if username exists
    $check = $conn->query("SELECT user_id FROM users WHERE username = '$username'");
    if ($check->num_rows > 0) {
        setFlash("Username '$username' already exists!", 'danger');
        $conn->close();
        header('Location: users.php');
        exit();
    }
    
    // Insert user
    $sql = "INSERT INTO users (username, password, role, full_name) 
            VALUES ('$username', '$password', '$role', '$full_name')";
    
    if ($conn->query($sql)) {
        setFlash("User '$username' added successfully!");
    } else {
        setFlash("Error adding user: " . $conn->error, 'danger');
    }
    $conn->close();
    header('Location: users.php');
    exit();
}

// If someone accesses this file directly without POST
header('Location: users.php');
exit();
?>