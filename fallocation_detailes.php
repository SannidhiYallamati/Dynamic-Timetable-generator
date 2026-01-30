<?php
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

// Fetch stored data from staff_details table
$sqlFetchData = "SELECT * FROM staff_details";
$resultFetchData = $conn->query($sqlFetchData);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Details</title>
    <style>
        /* Table Styling */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            background-color: #fff;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .data-table th,
        .data-table td {
            padding: 12px;
            text-align: left;
            border: 1px solid #ddd;
        }

        .data-table th {
            background-color: #4CAF50;
            color: white;
            font-weight: bold;
        }

        .data-table tr:nth-child(even) {
            background-color: #f2f2f2;
        }

        .data-table tr:hover {
            background-color: #f1f1f1;
        }

        .data-table td {
            word-wrap: break-word;
            max-width: 200px;
        }

        h2 {
            text-align: center;
            margin-top: 40px;
            font-size: 24px;
            color: #333;
        }
    </style>
</head>
<body>

<h2>Staff Details</h2>

<?php
if ($resultFetchData->num_rows > 0) {
    // Display the data in a table format
    echo '<table class="data-table">';
    echo '<thead>
            <tr>
                <th>Employee ID</th>
                <th>Faculty Name</th>
                <th>Year</th>
                <th>Course</th>
                <th>Branch</th>
                <th>Sections</th>
                <th>Labs</th>
                <th>Special Hours</th>
                <th>Subjects</th>
            </tr>
          </thead>';
    echo '<tbody>';
    while ($row = $resultFetchData->fetch_assoc()) {
        echo '<tr>';
        echo '<td>' . $row['employee_id'] . '</td>';
        echo '<td>' . $row['faculty_name'] . '</td>';
        echo '<td>' . $row['year'] . '</td>';
        echo '<td>' . $row['course'] . '</td>';
        echo '<td>' . $row['branch'] . '</td>';
        echo '<td>' . $row['sections'] . '</td>';
        echo '<td>' . $row['labs'] . '</td>';
        echo '<td>' . $row['special_hours'] . '</td>';
        echo '<td>' . $row['subjects'] . '</td>';
        echo '</tr>';
    }
    echo '</tbody>';
    echo '</table>';
} else {
    echo '<p>No data found in the database.</p>';
}

$conn->close();
?>

</body>
</html>
