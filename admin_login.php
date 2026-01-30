<?php
session_start();

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "myproject";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $admin_username = trim($_POST['name']);
    $admin_password = trim($_POST['password']);

    if (empty($admin_username) || empty($admin_password)) {
        echo "<script>alert('Both username and password are required.'); window.location.href='admin_login.html';</script>";
        exit();
    }

    $stmt = $conn->prepare("SELECT password FROM admin WHERE username = ?");
    $stmt->bind_param("s", $admin_username);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $stmt->bind_result($hashed_password);
        $stmt->fetch();

        if (password_verify($admin_password, $hashed_password)) {
            $_SESSION['admin_username'] = $admin_username; // Store username in session
            header("Location: homepage.html");
            exit();
        } else {
            echo "<script>alert('Invalid password. Please try again.'); window.location.href='admin_login.html';</script>";
            exit();
        }
    } else {
        echo "<script>alert('Username not found. Please try again.'); window.location.href='admin_login.html';</script>";
        exit();
    }

    $stmt->close();
}

$conn->close();
?>
