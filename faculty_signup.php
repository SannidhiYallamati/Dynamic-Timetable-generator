<?php
// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "myproject";  // Name of your database

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch employee IDs from the database
$sql = "SELECT employee_id, employee_name FROM employees";
$result = $conn->query($sql);

// Store employee data in an array
$employees = [];
while($row = $result->fetch_assoc()) {
    $employees[] = $row;
}

// If the employee ID is selected, fetch the corresponding employee name
$employeeName = '';
if (isset($_POST['employeeId']) && !empty($_POST['employeeId'])) {
    $employeeId = $_POST['employeeId'];
    $stmt = $conn->prepare("SELECT employee_name FROM employees WHERE employee_id = ?");
    $stmt->bind_param("s", $employeeId);
    $stmt->execute();
    $stmt->bind_result($employeeName);
    $stmt->fetch();
    $stmt->close();
}

// Close connection
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Faculty Signup</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f9;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            max-width: 500px;
            width: 100%;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            font-size: 14px;
            color: #555;
            display: block;
            margin-bottom: 5px;
        }
        .form-group select, .form-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #cccccc;
            border-radius: 5px;
            font-size: 14px;
        }
        .form-group input[readonly] {
            background-color: #f4f4f4;
        }
        .submit-btn {
            width: 100%;
            padding: 10px;
            background-color: #007bff;
            border: none;
            color: white;
            font-size: 16px;
            border-radius: 5px;
            cursor: pointer;
        }
        .submit-btn:hover {
            background-color: #0056b3;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Faculty Signup</h2>
        <form action="faculty_signup.php" method="POST">
            <div class="form-group">
                <label for="employeeId">Employee ID:</label>
                <select id="employeeId" name="employeeId" onchange="this.form.submit()" required>
                    <option value="">Select Employee ID</option>
                    <?php foreach ($employees as $employee): ?>
                        <option value="<?php echo $employee['employee_id']; ?>" <?php echo (isset($employeeId) && $employeeId == $employee['employee_id']) ? 'selected' : ''; ?>>
                            <?php echo $employee['employee_id']; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="employeeName">Employee Name:</label>
                <input type="text" id="employeeName" name="employeeName" value="<?php echo htmlspecialchars($employeeName); ?>" readonly>
            </div>
            <button type="submit" class="submit-btn">Signup</button>
        </form>
    </div>
</body>
</html> 