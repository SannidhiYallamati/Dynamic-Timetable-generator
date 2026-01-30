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

// Check if the required parameters (year, course, branch) are set
if (isset($_GET['year'], $_GET['course'], $_GET['branch'])) {
    $year = $_GET['year'];
    $course = $_GET['course'];
    $branch = $_GET['branch'];

    // Fetch the current record details (specific to year, course, branch)
    $sql = "SELECT * FROM lab_details WHERE year = ? AND course = ? AND branch = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $year, $course, $branch);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
    } else {
        die("No such record found.");
    }

    // Handle form submission to update the record
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $updated_labs = [];

        // Collect and validate lab values
        for ($i = 1; $i <= 8; $i++) {
            $lab = trim($_POST['lab' . $i]);
            // Skip empty labs
            if (!empty($lab)) {
                // Ensure the lab name allows special characters and spaces (no numbers)
                if (!preg_match("/^[A-Za-z\s\W_]+$/", $lab)) {
                    die("<p class='error-message'>Error: Only alphabetic characters, spaces, and special characters (excluding numbers) are allowed in lab $i.</p>");
                }
                $updated_labs[] = strtoupper($lab); // Convert to uppercase
            } else {
                $updated_labs[] = ""; // Store empty string for missing labs
            }
        }

        // Check for duplicate labs within the form (user input)
        $filtered_labs = array_filter($updated_labs); // Filter out empty labs
        $unique_labs = array_unique($filtered_labs); // Remove duplicates

        if (count($unique_labs) < count($filtered_labs)) {
            die("<p class='error-message'>Error: Duplicate labs are not allowed within the form.</p>");
        }

        // Prepare the SQL query to update the lab details
        $update_sql = "UPDATE lab_details SET 
            lab1 = ?, lab2 = ?, lab3 = ?, lab4 = ?, lab5 = ?, lab6 = ?, lab7 = ?, lab8 = ? 
            WHERE year = ? AND course = ? AND branch = ?";
        $stmt = $conn->prepare($update_sql);

        // Bind the parameters
        $stmt->bind_param(
            "sssssssssss",
            $updated_labs[0], 
            $updated_labs[1], 
            $updated_labs[2], 
            $updated_labs[3], 
            $updated_labs[4], 
            $updated_labs[5], 
            $updated_labs[6], 
            $updated_labs[7], 
            $year, 
            $course,
            $branch
        );

        // Execute the update query
        if ($stmt->execute()) {
            // Redirect to the view_lab_details page after update
            header("Location: view_lab_details.php?year=$year&course=$course&branch=$branch");
            exit();
        } else {
            echo "<p class='error-message'>Error updating record: " . $stmt->error . "</p>";
        }
        $stmt->close();
    }
} else {
    die("Required parameters are missing.");
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Lab Details</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f4f4f9;
        }
        .container {
            width: 50%;
            margin: 50px auto;
            background-color: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        h2 {
            text-align: center;
            color: #444;
        }
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #333;
        }
        input[type="text"] {
            width: 100%;
            padding: 10px;
            margin-bottom: 5px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 16px;
            text-transform: uppercase;
        }
        input[type="text"]:focus {
            border-color: #007BFF;
            outline: none;
            box-shadow: 0 0 5px rgba(0, 123, 255, 0.5);
        }
        .error-message {
            color: red;
            font-size: 14px;
            margin-top: 5px;
        }
        .error-border {
            border-color: red !important;
        }
        input[type="submit"] {
            width: 100%;
            padding: 12px;
            background-color: #4CAF50;
            border: none;
            border-radius: 4px;
            color: white;
            font-size: 18px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }
        input[type="submit"]:hover {
            background-color: #45a049;
        }
        input[type="submit"]:disabled {
            background-color: #ccc;
            cursor: not-allowed;
        }
        a {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #007BFF;
            text-decoration: none;
        }
        a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
<div class="container">
    <h2>Edit Lab Details</h2>

    <form method="POST">
        <!-- Display the year, course, and branch as read-only inputs (visible but not editable) -->
        <label for="year">Year:</label>
        <input type="text" id="year" name="year" value="<?php echo htmlspecialchars($row['year']); ?>" readonly><br><br>

        <label for="course">Course:</label>
        <input type="text" id="course" name="course" value="<?php echo htmlspecialchars($row['course']); ?>" readonly><br><br>

        <label for="branch">Branch:</label>
        <input type="text" id="branch" name="branch" value="<?php echo htmlspecialchars($row['branch']); ?>" readonly><br><br>

        <?php
        // Dynamically create fields for labs (lab1, lab2, ..., lab8)
        for ($i = 1; $i <= 8; $i++) {
            echo "<label for='lab" . $i . "'>Lab " . $i . ":</label>";
            echo "<input type='text' name='lab" . $i . "' id='lab" . $i . "' value='" . htmlspecialchars($row["lab" . $i]) . "'>";
            echo "<span class='error-message'></span><br><br>";
        }
        ?>

        <input type="submit" value="Update" disabled>
    </form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const inputs = document.querySelectorAll("input[name^='lab']");
    const submitButton = document.querySelector("input[type='submit']");

    function validateAndBlockDuplicates() {
        const values = Array.from(inputs).map(input => input.value.trim().toUpperCase());
        const duplicates = new Set();
        let hasError = false; // Tracks if there's any validation error

        // Identify duplicates in non-empty fields
        values.forEach((value, index) => {
            if (value && values.indexOf(value) !== index) {
                duplicates.add(value);
            }
        });

        // Display errors for invalid inputs and duplicates
        inputs.forEach((input, index) => {
            const errorElement = input.nextElementSibling;
            const value = input.value.trim();

            if (!/^[A-Za-z\s\W_]*$/.test(value)) { // Allow spaces and all special characters, but no numbers
                errorElement.textContent = "Only alphabetic characters, spaces, and special characters are allowed.";
                input.classList.add("error-border");
                hasError = true;
            } else if (duplicates.has(value.toUpperCase())) { // Check for duplicates
                errorElement.textContent = "Duplicate labs are not allowed.";
                input.classList.add("error-border");
                hasError = true;
            } else {
                errorElement.textContent = ""; // Clear error
                input.classList.remove("error-border");
            }
        });

        // Enable or disable the submit button based on validation
        submitButton.disabled = hasError; // Disable if there's any error
    }

    // Restrict input to alphabetic characters, spaces, and special characters
    inputs.forEach(input => {
        input.addEventListener('input', function (event) {
            // Convert to uppercase and validate after typing
            event.target.value = event.target.value.replace(/[^a-zA-Z\s\W_]/g, '').toUpperCase();
            validateAndBlockDuplicates();
        });
    });

    // Initial validation
    validateAndBlockDuplicates();
});
</script>
</body>
</html>

