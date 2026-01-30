<?php
// Database connection
$servername = "localhost";
$username = "root";  // Default username for XAMPP
$password = "";  // Default password for XAMPP (empty)
$dbname = "myproject";  // Name of your database

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Retrieve form data
$employeeId = $_POST['employeeId'];
$employeeName = $_POST['employeeName'];

// Check if employee ID or name already exists
$stmt = $conn->prepare("SELECT * FROM employees WHERE employee_id = ? OR employee_name = ?");
$stmt->bind_param("ss", $employeeId, $employeeName);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    // Employee ID or name already exists, display error and link to homepage
    echo "Either the Employee ID or Name already exists. <br>";
    echo "<a href='homepage.html'>Click here to go to the Homepage</a>";
} else {
    // Employee ID and name do not exist, proceed with insertion
    $insertStmt = $conn->prepare("INSERT INTO employees (employee_id, employee_name) VALUES (?, ?)");
    $insertStmt->bind_param("ss", $employeeId, $employeeName);

    if ($insertStmt->execute()) {
        // Success message with clickable link to homepage.html
        echo "Employee successfully added! <br>";
        echo "<a href='homepage.html'>Click here to go to the Homepage</a>";
        
         
    } else {
        // Error message if insertion fails
        echo "Error: " . $insertStmt->error;
    }

    $insertStmt->close();
}

// Close the statement and connection
$stmt->close();
$conn->close();
?>
<script>
    // Prevent back button navigation
    history.pushState(null, null, location.href);
    window.onpopstate = function () {
        history.pushState(null, null, location.href); // Reset history to prevent back navigation
    };
</script>