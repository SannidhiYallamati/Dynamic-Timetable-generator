<?php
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

// Step 1: Ensure the user is logged in
if (!isset($_SESSION['employee_id'])) {
    header('Location: login.php');
    exit();
}

// Get the logged-in faculty's employee ID
$employee_id = $_SESSION['employee_id'];

// Step 2: Query to get academic details for the logged-in faculty
$sql = "SELECT * FROM academic_details WHERE faculty_name = (SELECT fname FROM faculty WHERE employee_id = ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $employee_id); // Bind the employee ID
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $details = $result->fetch_assoc();
} else {
    $message = "No academic details found for this faculty.";
}

// Close the connection
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Academic Details</title>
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
        .details {
            margin-top: 30px;
        }
        .details p {
            font-size: 16px;
            margin-bottom: 10px;
        }
        .details label {
            font-weight: bold;
            color: #444;
        }
        .message {
            color: red;
            font-size: 18px;
            text-align: center;
            margin-bottom: 20px;
        }
        button {
            background-color: #007bff;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }
        button:hover {
            background-color: #0056b3;
        }
    </style>
</head>
<body>

    <div class="container">
        <h2>Academic Details</h2>

        <?php if (isset($message)) { ?>
            <div class="message"><?php echo $message; ?></div>
        <?php } else { ?>
            <div class="details">
                <!-- Display academic details -->
                <p><label>Year:</label> <?php echo htmlspecialchars($details['year']); ?></p>
                <p><label>Course:</label> <?php echo htmlspecialchars($details['course']); ?></p>
                <p><label>Branch:</label> <?php echo htmlspecialchars($details['branch']); ?></p>
                <p><label>Sections:</label> <?php echo htmlspecialchars($details['sections']); ?></p>
                <p><label>Labs:</label> <?php echo htmlspecialchars($details['labs']); ?></p>
                <p><label>Special Hours:</label> <?php echo htmlspecialchars($details['special_hours']); ?></p>
                <p><label>Subjects:</label> <?php echo htmlspecialchars($details['subjects']); ?></p>
                <p><label>Faculty Name:</label> <?php echo htmlspecialchars($details['faculty_name']); ?></p>
            </div>
        <?php } ?>

        <div class="details">
            <a href="facultyhomepage.html"><button>Go Back</button></a>
        </div>
    </div>

</body>
</html>