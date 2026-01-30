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

// Handle timetable display based on section
if (isset($_POST['sections'])) {
    $sections = $_POST['sections'];

    // Retrieve lab schedule data for the selected sections
    $timetable_data = [];
    foreach ($sections as $section) {
        $result = $conn->query("SELECT * FROM schedule_details WHERE section = '$section'");

        // Fetch data and organize it by day and hour
        while ($row = $result->fetch_assoc()) {
            // Store each lab schedule data under its day and hour
            $timetable_data[$section][$row['day']][$row['hours']] = [
                'lab_name' => $row['lab_name'],
                'room' => $row['room'],
            ];
        }
    }
    // Close the connection
    $conn->close();
?>

    <!-- Generate timetable HTML -->
    <!DOCTYPE html>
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

        col.day {
            width: 15%;
        }

        col.subject {
            width: 12%;
        }

        col.break, col.lunch {
            width: 8%;
        }

        th, td {
            text-align: center;
            padding: 12px;
            border: 1px solid #ddd;
            font-size: 1rem;
            color: #2c3e50;
            word-wrap: break-word;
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

        .editable {
            background-color: #ffffff;
            border: 1px solid #ccc;
            cursor: text;
        }

        .editable:focus {
            background-color: #f7f7f7;
            outline: none;
            border-color: #3498db;
        }
        </style>
    </head>
    <body>
        <?php
        // Loop through each section and generate the timetable
        foreach ($sections as $section) {
            echo '<h1>Timetable for Section: ' . $section . '</h1>';
            echo '<div class="table-container">
                    <table>
                        <colgroup>
                            <col class="day">
                            <col class="subject">
                            <col class="subject">
                            <col class="break">
                            <col class="subject">
                            <col class="subject">
                            <col class="lunch">
                            <col class="subject">
                            <col class="subject">
                            <col class="subject">
                        </colgroup>
                        <thead>
                            <tr>
                                <th></th>
                                <th>Hour 1</th>
                                <th>Hour 2</th>
                                <th></th>
                                <th>Hour 3</th>
                                <th>Hour 4</th>
                                <th></th>
                                <th>Hour 5</th>
                                <th>Hour 6</th>
                                <th>Hour 7</th>
                            </tr>
                        </thead>
                        <tbody>';

            $days_of_week = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
            foreach ($days_of_week as $day) {
                echo '<tr>';
                echo '<td>' . $day . '</td>';

                // Loop through each hour and display the corresponding lab name and room
                for ($hour = 1; $hour <= 7; $hour++) {
                    $hour_key = "HOUR " . $hour;
                    if (isset($timetable_data[$section][$day][$hour_key])) {
                        $lab_name = $timetable_data[$section][$day][$hour_key]['lab_name'];
                        $room = $timetable_data[$section][$day][$hour_key]['room'];
                        echo '<td>' . $lab_name . '<br>' . $room . '</td>';
                    } else {
                        echo '<td class="editable" contenteditable="true"></td>';
                    }
                }

                echo '</tr>';
            }

            echo '  </tbody>
                    </table>
                </div>';
        }
        ?>
    </body>
    </html>
<?php
}
?>
