<?php
$conn = new mysqli("localhost", "root", "", "myproject");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if (isset($_GET['employeeId'])) {
    $employeeId = $_GET['employeeId'];
    $stmt = $conn->prepare("SELECT employee_name FROM employees WHERE employee_id = ?");
    $stmt->bind_param("s", $employeeId);
    $stmt->execute();
    $stmt->bind_result($employeeName);
    $stmt->fetch();
    $stmt->close();

    if ($employeeName) {
        echo json_encode(['success' => true, 'employee_name' => $employeeName]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Employee not found']);
    }
}

$conn->close();
?>
