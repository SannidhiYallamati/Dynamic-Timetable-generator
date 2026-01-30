<?php
// Start session
session_start();

// Database credentials
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "myproject";

// Establish a database connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check for connection errors
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Initialize variables
$facultyName = '';
$employee_id = '';

// Check if the employee is logged in
if (isset($_SESSION['employee_id'])) {
    $employee_id = $_SESSION['employee_id'];

    // Fetch the faculty name based on employee_id
    $sqlFaculty = "SELECT fname FROM faculty WHERE employee_id = ?";
    $stmtFaculty = $conn->prepare($sqlFaculty);
    $stmtFaculty->bind_param("s", $employee_id); // Assuming employee_id is stored as a string
    $stmtFaculty->execute();
    $resultFaculty = $stmtFaculty->get_result();

    if ($resultFaculty->num_rows > 0) {
        $rowFaculty = $resultFaculty->fetch_assoc();
        $facultyName = $rowFaculty['fname'];
    } else {
        die("Error: Faculty name not found for the given employee ID.");
    }
    $stmtFaculty->close();
} else {
    // Redirect to login page if not logged in
    header('Location: login.php');
    exit();
}

// Generate a valid table name based on faculty name
$tableName = strtolower(preg_replace('/\s+/', '_', $facultyName)); // Replace spaces with underscores
$tableName = preg_replace('/[^a-zA-Z0-9_]/', '', $tableName); // Remove invalid characters

// Debugging table name
echo "<br>";

// Create the table if it doesn't exist
$sqlCreateTable = "CREATE TABLE IF NOT EXISTS `$tableName` (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    year VARCHAR(50) NOT NULL,
    course VARCHAR(50) NOT NULL,
    branch VARCHAR(50) NOT NULL,
    sections TEXT,
    labs TEXT,
    special_hours TEXT,
    subjects TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sqlCreateTable) === TRUE) {
    echo"<br>";
} else {
    die("Error creating table: " . $conn->error);
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $year = $_POST['year'] ?? '';
    $course = $_POST['course'] ?? '';
    $branch = $_POST['branch'] ?? '';
    $sections = isset($_POST['sections']) ? implode(',', $_POST['sections']) : '';
    $labs = isset($_POST['labs']) ? implode(',', $_POST['labs']) : '';
    $specialHours = isset($_POST['special_hours']) ? implode(',', $_POST['special_hours']) : '';
    $subjects = isset($_POST['subjects']) ? implode(',', $_POST['subjects']) : '';

    // Insert data into the dynamically created table
    $sqlInsert = "INSERT INTO `$tableName` (employee_id, year, course, branch, sections, labs, special_hours, subjects)
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmtInsert = $conn->prepare($sqlInsert);
    $stmtInsert->bind_param("isssssss", $employee_id, $year, $course, $branch, $sections, $labs, $specialHours, $subjects);

    if ($stmtInsert->execute()) {
        echo "<div class='message success'>Data inserted successfully into '$tableName'.</div>";
        echo "<div class='button-container'><a href='fsubmit_details.php' class='link'>View the inserted data</a></div>";
    } else {
        echo "<div class='message error'>Error inserting data: " . $stmtInsert->error . "</div>";
    }
    $stmtInsert->close();
}

// Close the database connection
$conn->close();
?>

<!-- CSS Styles -->
<style>
    body {
        font-family: 'Arial', sans-serif;
        background-color: #f4f6f9;
        margin: 0;
        padding: 0;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        height: 100vh;
        text-align: center;
    }

    .message {
        font-size: 18px;
        margin-bottom: 20px;
        padding: 15px;
        border-radius: 5px;
        text-align: center;
        width: 100%;
        max-width: 500px;
        font-weight: bold;
    }

    .success {
        background-color: #d4edda;
        color: #155724;
    }

    .error {
        background-color: #f8d7da;
        color: #721c24;
    }

    .button-container {
        margin-top: 20px;
    }

    .link {
        display: inline-block;
        padding: 12px 24px;
        background-color: #007bff;
        color: white;
        text-decoration: none;
        border-radius: 4px;
        font-weight: bold;
        transition: background-color 0.3s ease;
    }

    .link:hover {
        background-color: #0056b3;
    }
</style>
<html>
<div class="button-container">
            <a href="facultyhomepage.html"><button>Go Back</button></a>
        </div>
</html>
