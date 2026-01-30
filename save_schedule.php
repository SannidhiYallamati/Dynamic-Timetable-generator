<?php
// Start the session
session_start();

// Database connection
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

// Check if the form data is set
if (isset($_POST['year']) && isset($_POST['course']) && isset($_POST['branch']) && isset($_POST['section']) && isset($_POST['labs']) && isset($_POST['hours']) && isset($_POST['rooms']) && isset($_POST['days'])) {
    // Get the form data
    $year = $_POST['year'];
    $course = $_POST['course'];
    $branch = $_POST['branch'];
    $section = $_POST['section'];
    $labs = json_decode($_POST['labs'], true);  // Decode JSON string to array
    $hours = json_decode($_POST['hours'], true);  // Decode JSON string to array
    $rooms = json_decode($_POST['rooms'], true);  // Decode JSON string to array
    $days = json_decode($_POST['days'], true);  // Decode JSON string to array

    // Insert each lab, hours, room, and day combination into the database
    for ($i = 0; $i < count($labs); $i++) {
        $lab_name = $labs[$i];
        $hour = $hours[$i];
        $room = $rooms[$i];
        $day = $days[$i];

        // Prepare SQL query to insert data
        $sql = "INSERT INTO schedule_details (year, course, branch, section, lab_name, hours, room, day)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

        // Prepare the statement
        if ($stmt = $conn->prepare($sql)) {
            // Bind the parameters
            $stmt->bind_param("ssssssss", $year, $course, $branch, $section, $lab_name, $hour, $room, $day);

            // Execute the query
            if ($stmt->execute()) {
                echo "Schedule saved successfully!";
            } else {
                echo "Error: " . $stmt->error;
            }

            // Close the statement
            $stmt->close();
        } else {
            echo "Error: " . $conn->error;
        }
    }

    // Close the connection
    $conn->close();
} else {
    echo "Missing required data!";
}
?>
