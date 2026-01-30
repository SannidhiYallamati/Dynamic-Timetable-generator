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

// Collect data from GET
$year = $_GET['year'];
$course = $_GET['course'];
$branch = $_GET['branch'];

$sql = "SELECT sub1, sub2, sub3, sub4, sub5, sub6, sub7, sub8 
        FROM subject_details 
        WHERE year = ? AND course = ? AND branch = ? LIMIT 1";

$stmt = $conn->prepare($sql);
$stmt->bind_param("sss", $year, $course, $branch);
$stmt->execute();
$result = $stmt->get_result();

$subjects = [];
if ($row = $result->fetch_assoc()) {
    foreach ($row as $sub) {
        if (!empty($sub)) {
            $subjects[] = $sub;
        }
    }
}

echo json_encode($subjects);

$stmt->close();
$conn->close();
?>
