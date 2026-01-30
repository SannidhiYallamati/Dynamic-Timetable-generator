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

// Step 1: Check if form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get the values from the form
    $year = $_POST['year'];
    $course = $_POST['course'];
    $branch = $_POST['branch'];
    $employee_id = $_POST['employee_id']; // Assuming employee ID is being posted

    // Get the selected sections, labs, special hours, and subjects
    $sections = isset($_POST['sections']) ? implode(", ", $_POST['sections']) : '';
    $labs = isset($_POST['labs']) ? implode(", ", $_POST['labs']) : '';
    $special_hours = isset($_POST['special_hours']) ? implode(", ", $_POST['special_hours']) : '';
    $subjects = isset($_POST['subjects']) ? implode(", ", $_POST['subjects']) : '';

    // Step 2: Query to fetch the faculty's first name based on employee ID
    $faculty_sql = "SELECT fname FROM faculty WHERE employee_id = ?";
    $stmt = $conn->prepare($faculty_sql);
    $stmt->bind_param("s", $employee_id); // Bind the employee ID
    $stmt->execute();
    $result = $stmt->get_result();

    // Get the faculty first name
    $faculty_name = '';
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $faculty_name = $row['fname']; // Faculty first name
    } else {
        $faculty_name = 'Unknown Faculty'; // Default if no faculty found
    }

    // Step 3: Prepare SQL query to insert details into the database
    $sql = "INSERT INTO academic_details (year, course, branch, sections, labs, special_hours, subjects, faculty_name)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

    // Step 4: Prepare the statement and bind parameters
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("ssssssss", $year, $course, $branch, $sections, $labs, $special_hours, $subjects, $faculty_name);

        // Step 5: Execute the statement
        if ($stmt->execute()) {
            $message = "Academic details submitted successfully!";
        } else {
            $message = "Error: " . $stmt->error;
        }

        // Close the statement
        $stmt->close();
    } else {
        $message = "Error: " . $conn->error;
    }
}

// Close the connection
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Academic Details</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f9;
            margin: 0;
            padding: 0;
        }
        .container {
            width: 80%;
            max-width: 800px;
            margin: 50px auto;
            background-color: #fff;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }
        h2 {
            text-align: center;
            margin-top: 20px;
            color: #333;
        }
        .message {
            text-align: center;
            margin-top: 20px;
            font-size: 18px;
            font-weight: bold;
            color: green;
        }
        form {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
        }
        label, select, .checkbox-group h3 {
            margin-bottom: 10px;
            font-size: 16px;
        }
        select, input[type="checkbox"] {
            margin-right: 10px;
        }
        .checkbox-group {
            margin-bottom: 20px;
        }
        .checkbox-group label {
            display: block;
            font-size: 14px;
            margin-bottom: 5px;
        }
        button {
            padding: 10px 20px;
            background-color: #4CAF50;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
        }
        button:hover {
            background-color: #45a049;
        }
        .details {
            margin-top: 30px;
        }
        .details p {
            font-size: 16px;
            margin-bottom: 10px;
        }
        .details label {
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Submitted Academic Details</h2>
        
        <?php if (isset($message)) { ?>
            <div class="message"><?php echo $message; ?></div>
        <?php } ?>

        <div class="details">
            <!-- Display Year, Course, Branch -->
            <p><label for="year">Year:</label> <?php echo htmlspecialchars($year); ?></p>
            <p><label for="course">Course:</label> <?php echo htmlspecialchars($course); ?></p>
            <p><label for="branch">Branch:</label> <?php echo htmlspecialchars($branch); ?></p>
            
            <!-- Display Sections, Labs, Special Hours, Subjects -->
            <p><label for="sections">Sections:</label> <?php echo htmlspecialchars($sections); ?></p>
            <p><label for="labs">Labs:</label> <?php echo htmlspecialchars($labs); ?></p>
            <p><label for="special_hours">Special Hours:</label> <?php echo htmlspecialchars($special_hours); ?></p>
            <p><label for="subjects">Subjects:</label> <?php echo htmlspecialchars($subjects); ?></p>
            <p><label for="faculty_name">Faculty Name:</label> <?php echo htmlspecialchars($faculty_name); ?></p>
        </div>
        
        <div class="details">
            <a href="facultyhomepage.html"><button>Go Back</button></a>
        </div>
    </div>
</body>
</html>
