<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "myproject";

// Database connection
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch sections
if (isset($_POST['year']) && isset($_POST['course']) && isset($_POST['branch'])) {
    $year = $_POST['year'];
    $course = $_POST['course'];
    $branch = $_POST['branch'];

    $query = "SELECT sec1, sec2, sec3, sec4, sec5, sec6, sec7, sec8 
              FROM section_details 
              WHERE year = ? AND course = ? AND branch = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("sss", $year, $course, $branch);
    $stmt->execute();
    $result = $stmt->get_result();

    $sections = [];
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        foreach ($row as $sec) {
            if (!empty($sec)) {
                $sections[] = $sec;
            }
        }
    }

    echo json_encode(['sections' => $sections]);
}

$conn->close();
?>