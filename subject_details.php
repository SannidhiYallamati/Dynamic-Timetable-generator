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
    $num_subjects = $_POST['num_subjects'];

    // Collect subjects dynamically
    $subjects = [];
    for ($i = 1; $i <= $num_subjects; $i++) {
        $subjects[] = $_POST['subject' . $i];
    }

    // Prepare dynamic column placeholders for subjects (sub1, sub2, sub3, ...)
    $subject_columns = [];
    $subject_values = [];
    for ($i = 0; $i < $num_subjects; $i++) {
        $subject_columns[] = "sub" . ($i + 1);
        $subject_values[] = $subjects[$i];
    }

    // Prepare the SQL statement
    $columns = "year, course, branch, " . implode(", ", $subject_columns);
    $placeholders = "?, ?, ?, " . implode(", ", array_fill(0, $num_subjects, "?"));

    // Prepare SQL query
    $stmt = $conn->prepare("INSERT INTO subject_details ($columns) VALUES ($placeholders)");

    // Bind parameters dynamically
    $types = str_repeat("s", $num_subjects + 3); // "s" for string types (year, course, branch, and subjects)
    $stmt->bind_param($types, $year, $course, $branch, ...$subject_values);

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
