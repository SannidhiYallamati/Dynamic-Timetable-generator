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

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!empty($_POST['year']) && !empty($_POST['course']) && !empty($_POST['branch']) && !empty($_POST['subject'])) {
        $years = $_POST['year'];
        $courses = $_POST['course'];
        $branches = $_POST['branch'];
        $subjects = $_POST['subject'];

        $allInserted = true;

        for ($i = 0; $i < count($subjects); $i++) {
            $year = $conn->real_escape_string($years[$i]);
            $course = $conn->real_escape_string($courses[$i]);
            $branch = $conn->real_escape_string($branches[$i]);
            $subject = $conn->real_escape_string($subjects[$i]);

            // ✅ Check for duplicates before inserting
            $checkSql = "SELECT id FROM least_preference_subjects 
                         WHERE year='$year' AND course='$course' AND branch='$branch' AND subject_name='$subject'";
            $result = $conn->query($checkSql);

            if ($result->num_rows > 0) {
                echo "<p style='color:red;'>Duplicate found: $subject ($year, $course, $branch) already exists. Skipping...</p>";
                $allInserted = false;
                continue; // skip duplicate
            }

            // Insert only if not duplicate
            $sql = "INSERT INTO least_preference_subjects (year, course, branch, subject_name) 
                    VALUES ('$year', '$course', '$branch', '$subject')";
            if (!$conn->query($sql)) {
                $allInserted = false;
                echo "Error: " . $conn->error . "<br>";
            }
        }

        if ($allInserted) {
            echo "<p style='color:green;'>Preferences saved successfully!</p>";
        } else {
            echo "<p>Some preferences were skipped or not saved due to duplicates/errors.</p>";
        }
    } else {
        echo "<p>No data saved. Please select all fields properly.</p>";
    }
}

// ✅ Back Button
echo '<br><button onclick="window.history.back()">⬅ Back</button>';

$conn->close();
?>
