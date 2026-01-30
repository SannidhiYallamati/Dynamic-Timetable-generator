<?php
// Database configuration
$servername = "localhost";
$username = "root"; // default XAMPP username
$password = ""; // default XAMPP password (empty)
$dbname = "myproject"; // your database name

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check if form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Collect form data
    $admin_username = $_POST['username'];
    $admin_password = $_POST['password'];

    // Hash the password for security
    $hashed_password = password_hash($admin_password, PASSWORD_DEFAULT);

    // Prepare and bind
    $stmt = $conn->prepare("INSERT INTO admin (username, password) VALUES (?, ?)");
    $stmt->bind_param("ss", $admin_username, $hashed_password);

    // Execute the statement and check if successful
    if ($stmt->execute()) {
        // Success message with link to admin login
        echo "<div style='text-align: center; font-family: Arial; padding: 50px;'>
                 <h3>Your account has been created successfully!</h3>
                 <p><a href='admin_login.html' style='color: #007bff; text-decoration: none;'>Click here to login as Admin</a></p>
              </div>";
    } else {
        echo "Error: " . $stmt->error;
    }

    // Close the statement and connection
    $stmt->close();
}

$conn->close();
?>
