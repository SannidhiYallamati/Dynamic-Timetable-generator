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
    $num_sections = $_POST['num_sections'];

    // Collect section values dynamically
    $sections = [];
    for ($i = 1; $i <= $num_sections; $i++) {
        $sections[] = $_POST['section' . $i];
    }

    // Prepare dynamic column placeholders for sections (sec1, sec2, sec3, ...)
    $section_columns = [];
    $section_values = [];
    for ($i = 0; $i < $num_sections; $i++) {
        $section_columns[] = "sec" . ($i + 1);
        $section_values[] = $sections[$i];
    }

    // Prepare the SQL statement
    $columns = "year, course, branch, " . implode(", ", $section_columns);
    $placeholders = "?, ?, ?, " . implode(", ", array_fill(0, $num_sections, "?"));
    
    // Prepare SQL query
    $stmt = $conn->prepare("INSERT INTO section_details ($columns) VALUES ($placeholders)");

    // Bind parameters dynamically
    $types = str_repeat("s", $num_sections + 3); // "s" for string types (year, course, branch, and sections)
    $stmt->bind_param($types, $year, $course, $branch, ...$section_values);

    // Execute the query and check for success
    if ($stmt->execute()) {
        // Redirect to a confirmation page (submit_confirmation.html)
        header("Location: submit_confirmation.html");
        exit();
    } else {
        echo "Error: " . $stmt->error;
    }

    // Close the statement
    $stmt->close();
}

// Close the connection
$conn->close();
?>
