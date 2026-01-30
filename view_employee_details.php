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

// Retrieve employee_id from the URL (with validation)
$employeeId = isset($_GET['employee_id']) ? $_GET['employee_id'] : null;

if ($employeeId) {
    // Query to fetch employee details
    $sql = "SELECT * FROM employees WHERE employee_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $employeeId);
    $stmt->execute();
    $result = $stmt->get_result();

    // Check if employee exists
    if ($result->num_rows > 0) {
        $employee = $result->fetch_assoc();
        echo "<h2>Employee Details</h2>";
        echo "Employee ID: " . htmlspecialchars($employee['employee_id']) . "<br>";
        echo "Employee Name: " . htmlspecialchars($employee['employee_name']) . "<br>";
    } else {
        echo "Employee not found.";
    }

    $stmt->close();
} else {
    echo "No employee ID provided.";
}

$conn->close();
?>
