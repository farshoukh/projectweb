<?php

include "db.php";

// Check if the registration form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Info entered by the user
    $name = $_POST["name"];
    $email = $_POST["email"];

    // Hash the password for security
    $password = password_hash($_POST["password"], PASSWORD_DEFAULT);

    // Insert a new user into the database
    $sql = "INSERT INTO users (FullName, Email, PasswordHash)
            VALUES (?, ?, ?)";

    // Set the values for the SQL query
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $name, $email, $password);

    try {
        $stmt->execute();

        // Open the login page if registration is successful
        header("Location: login.html");
        exit();

    } catch (mysqli_sql_exception $e) {

        // Gives an error message if registration fails
        echo "Registration failed. Email may already exist.";
    }
}
?>
