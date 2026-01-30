<?php
if (isset($_POST['sections'])) {
    $sections = $_POST['sections'];

    // Sanitize each section in the array
    if (is_array($sections)) {
        $sections = array_map(function ($section) {
            return htmlspecialchars($section, ENT_QUOTES, 'UTF-8');
        }, $sections);
    } else {
        $sections = [htmlspecialchars($sections, ENT_QUOTES, 'UTF-8')];
    }

    // Database connection
    $conn = new mysqli('localhost', 'username', 'password', 'your_database');
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    // Retrieve year, course, branch
    $year = $_POST['year'];
    $course = $_POST['course'];
    $branch = $_POST['branch'];

    // Query to fetch lab schedule based on year, course, branch, and sections
    $sql = "SELECT day, hour, lab_name, section FROM lab_schedule 
            WHERE year = ? AND course = ? AND branch = ? AND section IN (" . implode(',', array_fill(0, count($sections), '?')) . ")";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssss", $year, $course, $branch, ...$sections);
    $stmt->execute();
    $result = $stmt->get_result();

    // Prepare a schedule array to hold lab names
    $schedule = [];
    while ($row = $result->fetch_assoc()) {
        // Store lab name based on day, hour, and section
        $schedule[$row['section']][$row['day']][$row['hour']] = $row['lab_name'];
    }

    // Close the database connection
    $stmt->close();
    $conn->close();

    // HTML output for the timetable
    echo '<!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Timetable</title>
        <style>
            body { font-family: "Helvetica Neue", sans-serif; background-color: #f4f4f9; color: #333; display: flex; flex-direction: column; align-items: center; margin: 0; padding: 20px; }
            h1 { color: #2c3e50; font-size: 2rem; text-align: center; }
            .table-container { width: 100%; max-width: 1200px; background-color: #fff; border-radius: 8px; box-shadow: 0 6px 12px rgba(0, 0, 0, 0.1); padding: 20px; }
            table { width: 100%; border-collapse: collapse; }
            th, td { text-align: center; padding: 12px; border: 1px solid #ddd; font-size: 1rem; color: #2c3e50; }
            th { background-color: #3498db; color: #fff; text-transform: uppercase; }
            .editable { background-color: #ffffff; border: 1px solid #ccc; cursor: text; }
            .editable:focus { background-color: #f7f7f7; border-color: #3498db; outline: none; }
        </style>
    </head>
    <body>';

    // Loop through each section to create a timetable
    foreach ($sections as $section) {
        echo '<h1>Timetable for Section: ' . $section . '</h1>';
        echo '<div class="table-container"><table><thead><tr><th></th><th>Hour 1</th><th>Hour 2</th><th>Hour 3</th><th>Hour 4</th><th>Hour 5</th><th>Hour 6</th><th>Hour 7</th></tr></thead><tbody>';

        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
        foreach ($days as $day) {
            echo '<tr><td>' . $day . '</td>';

            for ($hour = 1; $hour <= 7; $hour++) {
                // Check if there's a lab scheduled for the current day and hour
                $lab = isset($schedule[$section][$day][$hour]) ? $schedule[$section][$day][$hour] : '';
                echo '<td class="editable" contenteditable="true">' . htmlspecialchars($lab) . '</td>';
            }

            echo '</tr>';
        }

        echo '</tbody></table></div>';
    }

    echo '</body></html>';
}
?>
