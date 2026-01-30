<?php
// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "myproject"; // Corrected database name

$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check if form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $sname = $_POST['sname'];
    $registration_number = $_POST['registration_number'];
    $sbranch = $_POST['sbranch'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm-password'];

    // Check if passwords match
    if ($password !== $confirm_password) {
        echo "<script>alert('Passwords do not match');</script>";
        exit();
    }

    // Hash the password for security
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Insert query
    $sql = "INSERT INTO student (sname, sregistration_number, sbranch, semail, sphone, password) 
            VALUES ('$sname', '$registration_number', '$sbranch', '$email', '$phone', '$hashed_password')";

    // Execute query and handle errors
    if ($conn->query($sql) === TRUE) {
        echo "<script>alert('Account created successfully!');</script>";
    } else {
        if ($conn->errno == 1062) {
            echo "<script>alert('Registration number already exists. Please use a different one.');</script>";
        } else {
            echo "Error: " . $sql . "<br>" . $conn->error;
        }
    }

    // Close connection
    $conn->close();
}
?>
