<?php
// Database connection
$conn = new mysqli("localhost", "root", "", "myproject");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Retrieve form data
$employeeId = $_POST['employeeId'];
$fname = $_POST['fname'];
$designation = $_POST['designation'];
$gender = $_POST['gender'];
$email = $_POST['email'];
$phone = $_POST['phone'];
$password = password_hash($_POST['password'], PASSWORD_DEFAULT); // Hash the password

// Check for duplicate entries (skip phone check)
$sqlCheck = "SELECT * FROM faculty WHERE employee_id = ? OR email = ?";
$stmtCheck = $conn->prepare($sqlCheck);
$stmtCheck->bind_param("ss", $employeeId, $email);
$stmtCheck->execute();
$resultCheck = $stmtCheck->get_result();

if ($resultCheck->num_rows > 0) {
    // Display message on the same page if duplicate found
    echo "<div style='font-family: Arial, sans-serif; text-align: center; margin-top: 20%;'>
            <h2>Signup Failed!</h2>
            <p>Employee ID or Email already exists. Please try again with different details.</p>
            <a href='faculty_signup.php' style='color: #007bff; text-decoration: none; font-size: 16px;'>Go back to signup</a>
          </div>";
    exit;
}

// Insert data into the faculty table
$sql = "INSERT INTO faculty (employee_id, fname, designation, gender, email, phone, password) VALUES (?, ?, ?, ?, ?, ?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("sssssss", $employeeId, $fname, $designation, $gender, $email, $phone, $password);

if ($stmt->execute()) {
    // Display success message
    echo "<div style='font-family: Arial, sans-serif; text-align: center; margin-top: 20%;'>
            <h2>Signup Successful!</h2>
            <p>You have successfully registered as a faculty member.</p>
            <a href='facultylogin.html' style='color: #007bff; text-decoration: none; font-size: 16px;'>Click here to login</a>
          </div>";
} else {
    // Display failure message
    echo "<div style='font-family: Arial, sans-serif; text-align: center; margin-top: 20%;'>
            <h2>Signup Failed!</h2>
            <p>There was an error during signup. Please try again later.</p>
            <a href='faculty_signup_form.php' style='color: #007bff; text-decoration: none; font-size: 16px;'>Go back to signup</a>
          </div>";
}

$stmt->close();
$conn->close();
?>
