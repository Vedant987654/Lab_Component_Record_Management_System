<?php
include "db.php";

$username = "admin@123";
$password = password_hash("admin", PASSWORD_DEFAULT);
$role = "admin";

// check if exists
$check = $conn->query("SELECT * FROM users WHERE username='$username'");

if ($check->num_rows > 0) {
    echo "Admin already exists!";
} else {
    $conn->query("INSERT INTO users (username,password,role)
    VALUES ('$username','$password','$role')");
    echo "Admin Created!";
}
?>