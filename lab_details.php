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
    $num_labs = $_POST['num_labs'];

    // Collect labs dynamically
    $labs = [];
    for ($i = 1; $i <= $num_labs; $i++) {
        $labs[] = $_POST['lab' . $i];
    }

    // Prepare dynamic column placeholders for labs (lab1, lab2, lab3, ...)
    $lab_columns = [];
    $lab_values = [];
    for ($i = 0; $i < $num_labs; $i++) {
        $lab_columns[] = "lab" . ($i + 1);
        $lab_values[] = $labs[$i];
    }

    // Prepare the SQL statement
    $columns = "year, course, branch, " . implode(", ", $lab_columns);
    $placeholders = "?, ?, ?, " . implode(", ", array_fill(0, $num_labs, "?"));
    
    // Prepare SQL query
    $stmt = $conn->prepare("INSERT INTO lab_details ($columns) VALUES ($placeholders)");

    // Bind parameters dynamically
    $types = str_repeat("s", $num_labs + 3); // "s" for string types (year, course, branch, and labs)
    $stmt->bind_param($types, $year, $course, $branch, ...$lab_values);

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