<?php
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

// Delete functionality based on unique combination of year, course, and branch
if (isset($_GET['delete_id'])) {
    // Get the delete_id from the URL and split it into year, course, and branch
    $delete_id = $_GET['delete_id'];
    list($year, $course, $branch) = explode("-", $delete_id);  // Split the delete_id into components
    
    // Prepare the SQL query to delete the record based on year, course, and branch
    $delete_sql = "DELETE FROM subject_details WHERE year = ? AND course = ? AND branch = ?"; // Changed table name to 'subject_details'
    
    // Prepare and bind parameters to prevent SQL injection
    $stmt = $conn->prepare($delete_sql);
    $stmt->bind_param("sss", $year, $course, $branch);  // 'sss' means all parameters are strings
    
    if ($stmt->execute()) {
        // Redirect after deletion to refresh the page and avoid resubmission
        header("Location: view_subject_details.php"); // Changed file name to 'view_subject_details.php'
        exit();
    } else {
        echo "Error deleting record: " . $conn->error;
    }
    $stmt->close();
}

// SQL query to fetch all subject details
$sql = "SELECT * FROM subject_details"; // Changed table name to 'subject_details'
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Section Details</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3f37c9;
            --danger-color: #f72585;
            --success-color: #4cc9f0;
            --light-color: #f8f9fa;
            --dark-color: #212529;
            --shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s ease;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Roboto', sans-serif;
            line-height: 1.6;
            color: var(--dark-color);
            background-color: #f5f7fa;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        h2 {
            text-align: center;
            margin-bottom: 30px;
            color: var(--primary-color);
            font-weight: 500;
            position: relative;
            padding-bottom: 10px;
        }
        
        h2::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 3px;
            background: linear-gradient(to right, var(--primary-color), var(--success-color));
            border-radius: 3px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 30px 0;
            box-shadow: var(--shadow);
            border-radius: 8px;
            overflow: hidden;
            background: white;
            transition: var(--transition);
        }
        
        table:hover {
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }
        
        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #e0e0e0;
        }
        
        th {
            background-color: var(--primary-color);
            color: white;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        tr:nth-child(even) {
            background-color: rgba(67, 97, 238, 0.05);
        }
        
        tr:hover {
            background-color: rgba(67, 97, 238, 0.1);
            transform: scale(1.01);
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }
        
        .action-cell {
            display: flex;
            gap: 10px;
        }
        
        .btn {
            padding: 8px 15px;
            border-radius: 4px;
            text-decoration: none;
            font-weight: 500;
            transition: var(--transition);
            display: inline-block;
            font-size: 14px;
        }
        
        .delete-btn {
            background-color: var(--danger-color);
            color: white;
        }
        
        .delete-btn:hover {
            background-color: #d1146b;
            transform: translateY(-2px);
        }
        
        .edit-btn {
            background-color: var(--success-color);
            color: white;
        }
        
        .edit-btn:hover {
            background-color: #3ab4d9;
            transform: translateY(-2px);
        }
        
        .back-btn {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 20px;
            background-color: var(--secondary-color);
            color: white;
            text-decoration: none;
            border-radius: 4px;
            transition: var(--transition);
        }
        
        .back-btn:hover {
            background-color: #2a2a9b;
            transform: translateY(-2px);
            box-shadow: var(--shadow);
        }
        
        .no-records {
            text-align: center;
            padding: 30px;
            background: white;
            border-radius: 8px;
            box-shadow: var(--shadow);
            color: #666;
            font-size: 18px;
        }
        
        @media (max-width: 768px) {
            table {
                display: block;
                overflow-x: auto;
            }
            
            th, td {
                padding: 10px;
            }
            
            .action-cell {
                flex-direction: column;
                gap: 5px;
            }
            
            .btn {
                padding: 6px 10px;
                font-size: 12px;
            }
        }
        
        /* Animation for table rows */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        tr {
            animation: fadeIn 0.5s ease forwards;
            opacity: 0;
        }
        
        tr:nth-child(1) { animation-delay: 0.1s; }
        tr:nth-child(2) { animation-delay: 0.2s; }
        tr:nth-child(3) { animation-delay: 0.3s; }
        tr:nth-child(4) { animation-delay: 0.4s; }
        tr:nth-child(5) { animation-delay: 0.5s; }
        tr:nth-child(6) { animation-delay: 0.6s; }
        tr:nth-child(7) { animation-delay: 0.7s; }
        tr:nth-child(8) { animation-delay: 0.8s; }
        tr:nth-child(9) { animation-delay: 0.9s; }
        tr:nth-child(10) { animation-delay: 1.0s; }
    </style>
</head>
    <script>
        // Function to prevent back navigation
        function preventBackNavigation() {
            // Push the initial state onto the history stack
            history.pushState(null, document.title, location.href);

            // Listen for the popstate event
            window.onpopstate = function(event) {
                // Push a new state to keep the user on the current page
                history.pushState(null, document.title, location.href);
            };
        }

        // Execute the prevention function on page load
        window.onload = preventBackNavigation;
    </script>
</head>
<body>

<h2 style="text-align: center;">View Subject Details</h2> <!-- Changed heading to 'Subject Details' -->

<?php
if ($result->num_rows > 0) {
    echo "<table>";
    echo "<tr><th>Year</th><th>Course</th><th>Branch</th><th>Subjects</th><th>Action</th></tr>"; // Changed 'Sections' to 'Subjects'

    while($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row["year"]) . "</td>";
        echo "<td>" . htmlspecialchars($row["course"]) . "</td>";
        echo "<td>" . htmlspecialchars($row["branch"]) . "</td>";

        // Display subjects dynamically instead of sections
        $subjects = [];
        for ($i = 1; $i <= 8; $i++) {
            if (!empty($row["sub" . $i])) { // Changed 'sec' to 'sub'
                $subjects[] = htmlspecialchars($row["sub" . $i]); // Changed 'sec' to 'sub'
            }
        }
        echo "<td>" . implode(", ", $subjects) . "</td>"; // Changed 'sections' to 'subjects'

        // Add delete and edit buttons
        echo "<td>
                <a href='?delete_id=" . urlencode($row["year"] . "-" . $row["course"] . "-" . $row["branch"]) . "' class='delete-btn' onclick='return confirm(\"Are you sure you want to delete this record?\")'>Delete</a> | 
                <a href='admin_edit_subject.php?year=" . urlencode($row["year"]) . "&course=" . urlencode($row["course"]) . "&branch=" . urlencode($row["branch"]) . "' class='edit-btn'>Edit</a> <!-- Changed file name to 'edit_subject.php' -->
              </td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "No records found.";
}

$conn->close();
?>

<p><a href="homepage.html">Back</a></p> <!-- Changed file name to 'homepage.html' -->

</body>
</html>