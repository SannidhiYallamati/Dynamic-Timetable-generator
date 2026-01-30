<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['employee_id']) || !isset($_SESSION['fname'])) {
    header("Location: facultylogin.html");
    exit;
}

$faculty_name = $_SESSION['fname'];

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

        if (preg_match('/\((Lab)\)$/i', $entry)) {
            // Lab entry
            $labName = strstr($entry, ' (', true);
            $q = $mysqli->prepare("SELECT employee_name FROM lab_allocate WHERE lab = ? AND (section_1 = ? OR section_2 = ? OR section_3 = ?)");
            $q->bind_param("ssss", $labName, $section, $section, $section);
            $q->execute();
            $facRes = $q->get_result();
            $faculty = ($r = $facRes->fetch_assoc()) ? $r['employee_name'] : 'TBD';
            $q->close();
            $subject = "$labName (Lab)";
        } elseif (in_array(strtoupper($entry), ['COUN', 'SPORTS', 'LIBRARY'])) {
            // Special hour
            $sh = strtoupper($entry);
            $q = $mysqli->prepare("SELECT employee_name FROM special_hours_allocate WHERE special_hour = ? AND (? IN (section_1, section_2, section_3))");
            $q->bind_param("ss", $sh, $section);
            $q->execute();
            $facRes = $q->get_result();
            $faculty = ($r = $facRes->fetch_assoc()) ? $r['employee_name'] : 'TBD';
            $q->close();
            $subject = $sh;
        } else {
            // Normal subject
            $q = $mysqli->prepare("SELECT employee_name FROM subject_allocate WHERE subject = ? AND (? IN (section_1, section_2, section_3))");
            $q->bind_param("ss", $entry, $section);
            $q->execute();
            $facRes = $q->get_result();
            $faculty = ($r = $facRes->fetch_assoc()) ? $r['employee_name'] : 'TBD';
            $q->close();
            $subject = $entry;
        }

        // Save only current faculty's timetable
        if ($faculty === $faculty_name) {
            $facultySchedule[$day]["hour$h"] = "$subject<br><small>Sec: $section</small>";
        }
    }
}

$mysqli->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Timetable - <?php echo htmlspecialchars($faculty_name); ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 30px;
            background-color: #f0f0f0;
        }
        h2 {
            color: #333;
        }
        table {
            border-collapse: collapse;
            width: 100%;
            background: #fff;
            margin-bottom: 40px;
        }
        th, td {
            border: 1px solid #999;
            padding: 10px;
            text-align: center;
        }
        th {
            background-color: #5d00ff;
            color: #fff;
        }
        .lab-cell {
            background-color: #dff0d8;
        }
        .special-hour-cell {
            background-color: #ffeeba;
        }
    </style>
</head>
<body>

<h2>Timetable for Faculty: <?php echo htmlspecialchars($faculty_name); ?></h2>

<table>
    <thead>
        <tr>
            <th>Day</th>
            <?php for ($h = 1; $h <= 7; $h++) echo "<th>Hour $h</th>"; ?>
        </tr>
    </thead>
    <tbody>
        <?php
        $days = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
        foreach ($days as $day) {
            echo "<tr><td>$day</td>";
            for ($h = 1; $h <= 7; $h++) {
                $cellContent = $facultySchedule[$day]["hour$h"] ?? "&nbsp;";
                $cellClass = '';

                if (strpos($cellContent, '(Lab)') !== false) {
                    $cellClass = 'lab-cell';
                } elseif (preg_match('/^(COUN|SPORTS|LIBRARY)/i', $cellContent)) {
                    $cellClass = 'special-hour-cell';
                }

                echo "<td class='$cellClass'>$cellContent</td>";
            }
            echo "</tr>";
        }
        ?>
    </tbody>
</table>

</body>
</html>
