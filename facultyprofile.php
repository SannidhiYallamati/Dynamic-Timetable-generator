<?php
// Start the session
session_start();

// Database connection
$conn = new mysqli("localhost", "root", "", "myproject");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check if the employee_id session is set (this means the user is logged in)
if (isset($_SESSION['employee_id'])) {
    // Get the employee_id from session
    $employeeId = $_SESSION['employee_id'];

    // Retrieve employee details from the database
    $sql = "SELECT * FROM faculty WHERE employee_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $employeeId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        // Fetch the employee data
        $employee = $result->fetch_assoc();
    } else {
        echo "No profile found for this employee.";
        exit;
    }

    // Close the connection
    $stmt->close();
    $conn->close();
} else {
    echo "You are not logged in. Please log in first.";
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Faculty Profile</title>
    <style>
        /* General Reset */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f9;
            color: #333;
            padding: 30px;
        }

        h2 {
            text-align: center;
            margin-bottom: 20px;
            color: #4CAF50;
        }

        /* Table Styles */
        table {
            width: 60%;
            margin: 0 auto;
            border-collapse: collapse;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            background-color: #fff;
        }

        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background-color: #4CAF50;
            color: white;
        }

        tr:hover {
            background-color: #f1f1f1;
        }

        td {
            font-size: 16px;
        }

        /* Links Styling */
        a {
            display: inline-block;
            background-color: #4CAF50;
            color: white;
            padding: 10px 15px;
            text-decoration: none;
            border-radius: 5px;
            margin-top: 20px;
            text-align: center;
            font-size: 16px;
        }

        a:hover {
            background-color: #45a049;
        }

        /* Container */
        .profile-container {
            text-align: center;
            margin-top: 50px;
        }

        /* Mobile responsiveness */
        @media (max-width: 600px) {
            table {
                width: 90%;
            }

            h2 {
                font-size: 20px;
            }

            td, th {
                font-size: 14px;
            }
        }
    </style>
</head>
<body>

    <div class="profile-container">
        <h2>Faculty Profile</h2>

        <!-- Profile Table -->
        <table>
            <tr>
                <th>Employee ID</th>
                <td><?php echo htmlspecialchars($employee['employee_id']); ?></td>
            </tr>
            <tr>
                <th>Name</th>
                <td><?php echo htmlspecialchars($employee['fname']); ?></td>
            </tr>
            <tr>
                <th>Email</th>
                <td><?php echo htmlspecialchars($employee['email']); ?></td>
            </tr>
            <tr>
                <th>Gender</th>
                <td><?php echo htmlspecialchars($employee['gender']); ?></td>
            </tr>
            <tr>
                <th>Designation</th>
                <td><?php echo htmlspecialchars($employee['designation']); ?></td>
            </tr>
            <tr>
                <th>Phone</th>
                <td><?php echo htmlspecialchars($employee['phone']); ?></td>
            </tr>
        </table>

        <br>
        <a href="facultyhomepage.html">Homepage</a>
    </div>

</body>
</html>
