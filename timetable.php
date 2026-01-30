<?php
// Include the database connection file
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "myproject";
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check if form is submitted
if (isset($_POST['sections']) && isset($_POST['course']) && isset($_POST['year'])) {
    // Get POST data (sanitize for security)
    $sections = $_POST['sections'];
    $course = htmlspecialchars($_POST['course'], ENT_QUOTES, 'UTF-8');
    $year = htmlspecialchars($_POST['year'], ENT_QUOTES, 'UTF-8');
    
    // Ensure $sections is an array
    if (!is_array($sections)) {
        $sections = [$sections];
    }

    // HTML Header for displaying the timetable
    echo '<!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Timetable</title>
        <style>
            body {
                font-family: "Helvetica Neue", sans-serif;
                background-color: #f4f4f9;
                color: #333;
                display: flex;
                flex-direction: column;
                justify-content: flex-start;
                align-items: center;
                margin: 0;
                padding: 20px;
            }
            h1 {
                color: #2c3e50;
                margin-bottom: 20px;
                font-size: 2rem;
                text-align: center;
            }
            .table-container {
                width: 100%;
                max-width: 1200px;
                background-color: #fff;
                border-radius: 8px;
                box-shadow: 0 6px 12px rgba(0, 0, 0, 0.1);
                margin-bottom: 30px;
                padding: 20px;
                display: block;
                overflow-x: auto;
            }
            table {
                width: 100%;
                border-collapse: collapse;
                table-layout: fixed;
            }
            th, td {
                text-align: center;
                padding: 12px;
                border: 1px solid #ddd;
                font-size: 1rem;
                color: #2c3e50;
            }
            th {
                background-color: #3498db;
                color: #fff;
                text-transform: uppercase;
                font-weight: bold;
            }
            td {
                background-color: #ecf0f1;
            }
        </style>
    </head>
    <body>';

    // Loop through each section and display a table for each
    foreach ($sections as $section) {
        echo '<h1>Timetable for Section: ' . $section . '</h1>';
        
        // Check if the timetable already exists in the database
        $query_check = "SELECT timetable FROM generated_timetables 
                        WHERE section = '$section' AND course = '$course' AND year = '$year'";
        $result_check = $conn->query($query_check);

        if ($result_check->num_rows > 0) {
            // Timetable exists, fetch it
            $row = $result_check->fetch_assoc();
            $timetable_html = $row['timetable'];
        } else {
            // Timetable does not exist, generate it
            $timetable_html = generateTimetable($conn, $section, $course, $year);

            // Store the generated timetable in the database
            $query_insert = "INSERT INTO generated_timetables (section, course, year, timetable) 
                             VALUES ('$section', '$course', '$year', '" . $conn->real_escape_string($timetable_html) . "')";
            $conn->query($query_insert);
        }

        // Display the timetable
        echo $timetable_html;
    }

    echo '</body>
    </html>';

} else {
    echo "Please select a valid section, course, and year.";
}

// Function to generate the timetable
function generateTimetable($conn, $section, $course, $year) {
    // Initialize the timetable HTML
    $timetable = '<div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Day</th>
                                <th>Hour 1</th>
                                <th>Hour 2</th>
                                <th>Hour 3</th>
                                <th>Hour 4</th>
                                <th>Hour 5</th>
                                <th>Hour 6</th>
                                <th>Hour 7</th>
                            </tr>
                        </thead>
                        <tbody>';

    // Query to fetch timetable data
    $query = "SELECT * FROM schedule_details 
              WHERE section = '$section' AND course = '$course' AND year = '$year'
              ORDER BY FIELD(day, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday')";
    $result = $conn->query($query);

    // Process the fetched schedule data
    while ($row = $result->fetch_assoc()) {
        $timetable .= "<tr><td>{$row['day']}</td>";
        for ($hour = 1; $hour <= 7; $hour++) {
            $lab_name = isset($row["hour$hour"]) ? $row["hour$hour"] : '';
            $timetable .= "<td>$lab_name</td>";
        }
        $timetable .= "</tr>";
    }

    $timetable .= '</tbody></table></div>';
    return $timetable;
}
?>