<?php
// Database connection
$conn = new mysqli("localhost", "root", "", "myproject");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Retrieve form data
$employeeId = $_POST['employeeId'];
$password = $_POST['password'];

// Check if employee ID exists
$sql = "SELECT * FROM faculty WHERE employee_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $employeeId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    // Fetch the user data
    $user = $result->fetch_assoc();

    // Verify password
    if (password_verify($password, $user['password'])) {
        // Start session and redirect to dashboard or faculty page
        session_start();
        $_SESSION['employee_id'] = $user['employee_id'];
        $_SESSION['fname'] = $user['fname'];
        header("Location: facultyhomepage.html");
    } else {
        // Incorrect password
        echo "<div style='text-align: center; margin-top: 20%;'>
                <h2>Login Failed!</h2>
                <p>Incorrect password. Please try again.</p>
                <a href='facultylogin.html'>Go back to login</a>
              </div>";
    }
} else {
    // Employee ID not found
    echo "<div style='text-align: center; margin-top: 20%;'>
            <h2>Login Failed!</h2>
            <p>Employee ID not found. Please try again.</p>
            <a href='facultylogin.html'>Go back to login</a>
          </div>";
}

$stmt->close();
$conn->close();
?>