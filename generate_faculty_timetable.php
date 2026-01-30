<?php
$mysqli = new mysqli("localhost", "root", "", "myproject");
if ($mysqli->connect_error) die("Connection failed: " . $mysqli->connect_error);

// Fetch all saved timetables
$sql = "SELECT section, day, hour1, hour2, hour3, hour4, hour5, hour6, hour7 FROM final_timetable";
$res = $mysqli->query($sql);
if (!$res) die("Query error: " . $mysqli->error);

$facultySchedule = [];

while ($row = $res->fetch_assoc()) {
    $section = $row['section'];
    $day = $row['day'];
    
    for ($h = 1; $h <= 7; $h++) {
        $hourKey = "hour$h";
        $entry = trim($row[$hourKey]);
        if ($entry === '') continue;

        // Check if it's lab / special or subject
        if (preg_match('/\((Lab)\)$/i', $entry)) {
            $labName = strstr($entry, ' (', true);
            // Lookup faculty from lab_allocate for this section + lab
            $q = $mysqli->prepare("SELECT employee_name FROM lab_allocate WHERE lab = ? AND (section_1 = ? OR section_2 = ? OR section_3 = ?)");
            $q->bind_param("ssss", $labName, $section, $section, $section);
            $q->execute();
            $facRes = $q->get_result();
            $faculty = ($r = $facRes->fetch_assoc()) ? $r['employee_name'] : 'TBD';
            $q->close();
            $subject = "$labName (Lab)";
        } elseif (in_array(strtoupper($entry), ['COUN', 'SPORTS', 'LIBRARY'])) {
            // It's a special hour; fetch faculty
            $sh = strtoupper($entry);
            $q = $mysqli->prepare("SELECT employee_name FROM special_hours_allocate 
                                  WHERE special_hour = ? AND (? IN (section_1, section_2, section_3))");
            $q->bind_param("ss", $sh, $section);
            $q->execute();
            $facRes = $q->get_result();
            $faculty = ($r = $facRes->fetch_assoc()) ? $r['employee_name'] : 'TBD';
            $q->close();
            $subject = $sh;
        } else {
            // Normal subject
            $q = $mysqli->prepare("SELECT employee_name FROM subject_allocate 
                                  WHERE subject = ? AND (? IN (section_1, section_2, section_3))");
            $q->bind_param("ss", $entry, $section);
            $q->execute();
            $facRes = $q->get_result();
            $faculty = ($r = $facRes->fetch_assoc()) ? $r['employee_name'] : 'TBD';
            $q->close();
            $subject = $entry;
        }

        $facultySchedule[$faculty][$day]["hour$h"] = "$subject<br><small>Sec: $section</small>";
    }
}


// IMPORTANT: Move the HTML/CSS head section BEFORE any HTML output
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Faculty Timetables</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 20px;
            background-color: #f4f7f6;
            color: #333;
        }

        h2 { /* Changed from h3 to h2 as per your output for Faculty name */
            color: #2c3e50;
            border-bottom: 2px solid #3498db;
            padding-bottom: 10px;
            margin-top: 40px;
            font-size: 2em; /* Slightly larger for main faculty heading */
        }
        
        h3 { /* Retained for possible subheadings, adjusted for clarity */
            color: #34495e;
            margin-top: 30px;
            font-size: 1.6em;
        }


        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            background-color: #fff;
        }

        th, td {
            border: 1px solid #ddd;
            padding: 12px 15px;
            text-align: center;
        }

        th {
            background-color: #3498db;
            color: white;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 0.9em;
        }

        td {
            background-color: #ecf0f1;
            color: #555;
        }

        /* Note: input[type="text"] styles are not needed here as you are displaying, not inputting */
        /* You might want to style the content of the cells differently */

        .lab-cell {
            background-color: #d9edf7; /* Light blue for labs */
            color: #31708f;
            font-weight: bold;
        }

        .special-hour-cell {
            background-color: #dff0d8; /* Light green for special hours */
            color: #3c763d;
            font-weight: bold;
        }
        
        small {
            color: #777;
            font-size: 0.8em;
        }

        /* The button and ul/li styles from your previous code are not directly used in *this* script's output,
           as this script only displays faculty timetables. I'm keeping them commented or adjusted if they were
           intended for some other part of a larger system.
        */
        /*
        button[type="submit"] {
            background-color: #28a745;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 1.1em;
            margin-top: 15px;
            transition: background-color 0.3s ease, transform 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        button[type="submit"]:hover {
            background-color: #218838;
            transform: translateY(-2px);
        }

        button[type="submit"]:active {
            transform: translateY(0);
        }

        button[type="submit"]::before {
            content: "💾";
            font-size: 1.2em;
            margin-right: 5px;
        }


        ul {
            list-style-type: none;
            padding: 0;
            margin-top: 15px;
            background-color: #fff;
            border: 1px solid #eee;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }

        ul li {
            padding: 10px 15px;
            border-bottom: 1px solid #eee;
            color: #444;
        }

        ul li:last-child {
            border-bottom: none;
        }
        */

        hr {
            border: 0;
            height: 1px;
            background-image: linear-gradient(to right, rgba(0, 0, 0, 0), rgba(0, 0, 0, 0.25), rgba(0, 0, 0, 0));
            margin: 50px 0;
        }
    </style>
</head>
<body>

<?php
// Display each faculty's timetable
foreach ($facultySchedule as $faculty => $daysData) {
    echo "<h2>Faculty: $faculty</h2>";
    echo "<table><thead><tr><th>Day</th>";
    // Assuming 7 hours per day for faculty timetable as well
    $hoursPerDay = 7; 
    for ($h = 1; $h <= $hoursPerDay; $h++) echo "<th>Hour $h</th>";
    echo "</tr></thead><tbody>";

    foreach (['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'] as $day) {
        echo "<tr><td>$day</td>";
        for ($h = 1; $h <= $hoursPerDay; $h++) {
            $cellContent = $daysData[$day]["hour$h"] ?? "&nbsp;";
            $cellClass = '';

            // Determine cell class for styling (re-applying logic here)
            // You might need to parse $cellContent to check for "(Lab)" or special hours
            if (strpos($cellContent, '(Lab)') !== false) {
                $cellClass = 'lab-cell';
            } elseif (preg_match('/^(COUN|SPORTS|LIBRARY)/i', $cellContent)) { // Check if starts with special hour code
                $cellClass = 'special-hour-cell';
            }
            
            echo "<td class='$cellClass'>$cellContent</td>";
        }
        echo "</tr>";
    }
    echo "</tbody></table><br><br>";
}

$mysqli->close(); // Corrected variable name from $conn to $mysqli
?>
</body>
</html>