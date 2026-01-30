<?php
// Start the session to retrieve logged-in user details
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

$facultyName = '';  // Initialize faculty name
$employeeId = '';   // Initialize employee ID

// Check if user is logged in and retrieve employee details
if (isset($_SESSION['employee_id'])) {
    $employee_id = $_SESSION['employee_id'];  // Assuming employee_id is stored in the session

    // Query to fetch faculty name based on employee_id
    $sqlFaculty = "SELECT fname FROM faculty WHERE employee_id = ?";
    $stmtFaculty = $conn->prepare($sqlFaculty);
    $stmtFaculty->bind_param("s", $employee_id);
    $stmtFaculty->execute();
    $resultFaculty = $stmtFaculty->get_result();

    if ($resultFaculty->num_rows > 0) {
        $rowFaculty = $resultFaculty->fetch_assoc();
        $facultyName = $rowFaculty['fname'];  // Store the faculty name
    }

    // Store employee ID for display
    $employeeId = $employee_id;

    $stmtFaculty->close();
} else {
    // Redirect to login page if not logged in
    header('Location: login.php');
    exit();
}

// Handle form submission for inserting data into staff_details
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Debugging - print out the POST data to ensure 'sections' is being submitted
    $year = $_POST['year'] ?? '';
    $course = $_POST['course'] ?? '';
    $branch = $_POST['branch'] ?? '';
    
    // Collect dynamically selected sections (single value from radio buttons)
    $sections = isset($_POST['sections']) ? $_POST['sections'] : ''; // Directly get selected section
    
    // Convert arrays into comma-separated strings
    $labs = isset($_POST['labs']) ? implode(',', $_POST['labs']) : '';
    $specialHours = isset($_POST['special_hours']) ? implode(',', $_POST['special_hours']) : '';
    $subjects = isset($_POST['subjects']) ? implode(',', $_POST['subjects']) : '';

    // Prepare the SQL query to insert the data
    $sqlInsert = "INSERT INTO `staff_details` 
                    (employee_id, faculty_name, year, course, branch, sections, labs, special_hours, subjects)
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

    // Prepare the statement and bind parameters
    $stmtInsert = $conn->prepare($sqlInsert);
    $stmtInsert->bind_param("sssssssss", $employeeId, $facultyName, $year, $course, $branch, $sections, $labs, $specialHours, $subjects);

    // Execute the query
    if ($stmtInsert->execute()) {
        echo "<div class='message success'> </div>";
    } else {
        echo "<div class='message error'>Error inserting data: " . $stmtInsert->error . "</div>";
    }

    // Close the statement
    $stmtInsert->close();
}
?>

<html>
<head>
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
</html>

<?php
// Fetch stored data from staff_details table for the logged-in user only
$sqlFetchData = "SELECT * FROM staff_details WHERE employee_id = ?";
$stmtFetchData = $conn->prepare($sqlFetchData);
$stmtFetchData->bind_param("s", $employeeId);  // Bind the logged-in employee_id
$stmtFetchData->execute();
$resultFetchData = $stmtFetchData->get_result();

if ($resultFetchData->num_rows > 0) {
    // Display the data in a table format
    echo '<h2></h2>';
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
    echo '<p>No data found for the logged-in user.</p>';
}

// Close the statement
$stmtFetchData->close();
?>
