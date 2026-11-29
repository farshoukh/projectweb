<?php

session_start();

include "db.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = $_POST["email"];
    $password = $_POST["password"];

    // Search for the user by email
    $sql = "SELECT UserID, FullName, Email, PasswordHash FROM users WHERE Email = ?";

    // Set the value for the SQL query
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();

    // Get the user from the database
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    // Check email and password
    if ($user && password_verify($password, $user["PasswordHash"])) {

        session_regenerate_id(true);

        // Save user info in the session
        $_SESSION["loggedin"] = true;
        $_SESSION["email"] = $user["Email"];
        $_SESSION["user_id"] = $user["UserID"];
        $_SESSION["user_name"] = $user["FullName"];

        header("Location: dashboard.php");
        exit();

    } else {
        echo "Invalid email or password.";
    }
}
?>
