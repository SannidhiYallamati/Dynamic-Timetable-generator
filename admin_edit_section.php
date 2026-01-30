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
    $sql = "SELECT * FROM section_details WHERE year = ? AND course = ? AND branch = ?";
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
        $updated_sections = [];

        // Collect and validate section values
        for ($i = 1; $i <= 8; $i++) {
            $section = trim($_POST['sec' . $i]);
            if (!empty($section)) {
                // Allow only letters, special characters, and spaces (but no numbers)
                if (!preg_match("/^[A-Za-z!@#$%^&*(),.?\":{}|<>_+\-= ]*$/", $section)) {
                    die("<p class='error-message'>Error: Invalid characters in section $i. Only letters, special characters, and spaces are allowed (no numbers).</p>");
                }
                $updated_sections[] = strtoupper($section);
            } else {
                $updated_sections[] = "";
            }
        }

        // Check for duplicate sections
        $filtered_sections = array_filter($updated_sections);
        $unique_sections = array_unique($filtered_sections);

        if (count($unique_sections) < count($filtered_sections)) {
            die("<p class='error-message'>Error: Duplicate sections are not allowed within the form.</p>");
        }

        // Prepare the SQL query to update the section details
        $update_sql = "UPDATE section_details SET 
            sec1 = ?, sec2 = ?, sec3 = ?, sec4 = ?, sec5 = ?, sec6 = ?, sec7 = ?, sec8 = ? 
            WHERE year = ? AND course = ? AND branch = ?";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param(
            "sssssssssss",
            $updated_sections[0], 
            $updated_sections[1], 
            $updated_sections[2], 
            $updated_sections[3], 
            $updated_sections[4], 
            $updated_sections[5], 
            $updated_sections[6], 
            $updated_sections[7], 
            $year, 
            $course,
            $branch
        );

        // Execute the update query
        if ($stmt->execute()) {
            header("Location: view_section_details.php?year=$year&course=$course&branch=$branch");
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
    <title>Edit Section Details</title>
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
    <h2>Edit Section Details</h2>

    <form method="POST">
        <label for="year">Year:</label>
        <input type="text" id="year" name="year" value="<?php echo htmlspecialchars($row['year']); ?>" readonly><br><br>

        <label for="course">Course:</label>
        <input type="text" id="course" name="course" value="<?php echo htmlspecialchars($row['course']); ?>" readonly><br><br>

        <label for="branch">Branch:</label>
        <input type="text" id="branch" name="branch" value="<?php echo htmlspecialchars($row['branch']); ?>" readonly><br><br>

        <?php
        for ($i = 1; $i <= 8; $i++) {
            echo "<label for='sec" . $i . "'>Section " . $i . ":</label>";
            echo "<input type='text' name='sec" . $i . "' id='sec" . $i . "' value='" . htmlspecialchars($row["sec" . $i]) . "'>";
            echo "<span class='error-message'></span><br><br>";
        }
        ?>

        <input type="submit" value="Update" disabled>
    </form>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const inputs = document.querySelectorAll("input[name^='sec']");
        const submitButton = document.querySelector("input[type='submit']");

        function validateAndBlockDuplicates() {
            const values = Array.from(inputs).map(input => input.value.trim());
            const duplicates = new Set();
            let hasError = false;

            values.forEach((value, index) => {
                if (value && values.indexOf(value) !== index) {
                    duplicates.add(value);
                }
            });

            inputs.forEach((input, index) => {
                const errorElement = input.nextElementSibling;
                const value = input.value.trim();

                // Allow only letters, spaces, and special characters (no numbers)
                if (!/^[A-Za-z!@#$%^&*(),.?":{}|<>_+\-= ]*$/.test(value)) {
                    errorElement.textContent = "Invalid characters detected.";
                    input.classList.add("error-border");
                    hasError = true;
                } else if (duplicates.has(value)) {
                    errorElement.textContent = "Duplicate sections are not allowed.";
                    input.classList.add("error-border");
                    hasError = true;
                } else {
                    errorElement.textContent = ""; 
                    input.classList.remove("error-border");
                }
            });

            submitButton.disabled = hasError; 
        }

        inputs.forEach(input => {
            input.addEventListener('input', function (event) {
                // Allow only alphabetic characters, spaces, and special characters
                event.target.value = event.target.value.replace(/[^a-zA-Z!@#$%^&*(),.?":{}|<>_+\-= ]/g, '');
                validateAndBlockDuplicates();
            });
        });

        validateAndBlockDuplicates();
    });
    </script>
</div>
</body>
</html>
