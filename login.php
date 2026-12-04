<?php

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: login.html");
    exit();
}

$email = trim((string) filter_input(INPUT_POST, "email"));
$submitted_password = (string) filter_input(INPUT_POST, "password");

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150 || $submitted_password === "") {
    http_response_code(400);
    exit('Enter a valid email and password. <a href="login.html">Back to login</a>');
}

session_start();
require "db.php";

// Search for the user by email.
$sql = "SELECT UserID, FullName, Email, PasswordHash FROM users WHERE Email = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $email);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user || !password_verify($submitted_password, $user["PasswordHash"])) {
    http_response_code(401);
    exit('Invalid email or password. <a href="login.html">Back to login</a>');
}

session_regenerate_id(true);
$_SESSION["loggedin"] = true;
$_SESSION["email"] = $user["Email"];
$_SESSION["user_id"] = $user["UserID"];
$_SESSION["user_name"] = $user["FullName"];

header("Location: dashboard.php");
exit();
