<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "myproject";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check if form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data
    $year = $_POST['year'];
    $course = $_POST['course'];
    $branch = $_POST['branch'];
    $num_hours = $_POST['num_hours'];

    // Collect special hours dynamically
    $special_hours = [];
    for ($i = 1; $i <= $num_hours; $i++) {
        $special_hours[] = $_POST['hour' . $i];
    }

    // Prepare dynamic column placeholders for special hours (hour1, hour2, hour3, ...)
    $hour_columns = [];
    $hour_values = [];
    for ($i = 0; $i < $num_hours; $i++) {
        $hour_columns[] = "hour" . ($i + 1);
        $hour_values[] = $special_hours[$i];
    }

    // Prepare the SQL statement
    $columns = "year, course, branch, " . implode(", ", $hour_columns);
    $placeholders = "?, ?, ?, " . implode(", ", array_fill(0, $num_hours, "?"));
    
    // Prepare SQL query
    $stmt = $conn->prepare("INSERT INTO special_hours ($columns) VALUES ($placeholders)");

    // Bind parameters dynamically
    $types = str_repeat("s", $num_hours + 3); // "s" for string types (year, course, branch, and special hours)
    $stmt->bind_param($types, $year, $course, $branch, ...$hour_values);

    if ($stmt->execute()) {
        header("Location: submit_confirmation.html");
        exit();
    } else {
        echo "Error: " . $stmt->error;
    }

    $stmt->close();
}
$conn->close();
?>
