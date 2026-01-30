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

// Initialize response array
$response = [];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $year = $_POST['year'];
    $course = $_POST['course'];
    $branch = $_POST['branch'];

    // Fetch sections from section_details table
    $sqlSections = "SELECT sec1, sec2, sec3, sec4, sec5, sec6, sec7, sec8
                    FROM section_details 
                    WHERE year = ? AND course = ? AND branch = ?";
    $stmtSections = $conn->prepare($sqlSections);
    $stmtSections->bind_param("sss", $year, $course, $branch);
    $stmtSections->execute();
    $resultSections = $stmtSections->get_result();

    if ($resultSections->num_rows > 0) {
        $rowSections = $resultSections->fetch_assoc();
        $sections = [];
        for ($i = 1; $i <= 8; $i++) {
            $sec = "sec" . $i;
            if (!empty($rowSections[$sec])) {
                $sections[] = $rowSections[$sec];
            }
        }
        $response['sections'] = $sections;
    }

    // Fetch lab names from lab_details table
    $sqlLabs = "SELECT lab1, lab2, lab3, lab4
                FROM lab_details 
                WHERE year = ? AND course = ? AND branch = ?";
    $stmtLabs = $conn->prepare($sqlLabs);
    $stmtLabs->bind_param("sss", $year, $course, $branch);
    $stmtLabs->execute();
    $resultLabs = $stmtLabs->get_result();

    if ($resultLabs->num_rows > 0) {
        $rowLabs = $resultLabs->fetch_assoc();
        $labs = [];
        for ($i = 1; $i <= 4; $i++) {
            $lab = "lab" . $i;
            if (!empty($rowLabs[$lab])) {
                $labs[] = $rowLabs[$lab];
            }
        }
        $response['labs'] = $labs;
    }

    // Close statements
    $stmtSections->close();
    $stmtLabs->close();

    // Return response as JSON
    echo json_encode($response);
    exit();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Academic Details</title>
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
    </style>
</head>
<body>
    <div class="container">
        <h2>Academic Details - Select Details</h2>
        <form id="academic-form">
            <label for="year">Select Year:</label>
            <select id="year" name="year" required>
                <option value="" disabled selected>Select Year</option>
                <option value="1st Year">1st Year</option>
                <option value="2nd Year">2nd Year</option>
                <option value="3rd Year">3rd Year</option>
                <option value="4th Year">4th Year</option>
            </select>

            <label for="course">Select Course:</label>
            <select name="course" id="course" required>
                <option value="" disabled selected>Select Course</option>
                <option value="BTech">B.Tech</option>
                <option value="MTech">M.Tech</option>
                <option value="BSc">B.Sc</option>
                <option value="MSc">M.Sc</option>
                <option value="MCA">MCA</option>
            </select><br>

            <label for="branch">Select Branch:</label>
            <select name="branch" id="branch" required>
                <option value="" disabled selected>Select Branch</option>
                <option value="CSE">Computer Science Engineering (CSE)</option>
                <option value="ECE">Electronics and Communication Engineering (ECE)</option>
                <option value="ME">Mechanical Engineering (ME)</option>
                <option value="EE">Electrical Engineering (EE)</option>
                <option value="AI">Artificial Intelligence(AI)</option>
                <option value="DS">Data Science(DS)</option>
                <option value="ML">Machine Learning(ML)</option>
                <option value="CyberSecurity">Cyber Security(CS)</option>
                <option value="CloudComputing">Cloud Computing(CC)</option>
                <option value="AIML">Artificial Intelligence & Machine Learning(AI&ML)</option>
                <option value="AIDS">Artificial Intelligence & Data Science(AI&DS)</option>
            </select><br>

            <!-- Sections Dropdown -->
            <label for="sections">Select Section:</label>
            <select id="sections" name="sections" required>
                <option value="" disabled selected>Select Section</option>
            </select><br>

            <!-- Display Labs as Text -->
            <div class="checkbox-group">
                <h3>Labs:</h3>
                <div id="labs-container"></div>
            </div>

            <button type="submit">Submit</button>
        </form>
    </div>

    <script>
        // Wait for DOM to be ready
        document.addEventListener('DOMContentLoaded', function() {
            // Select the elements
            const year = document.getElementById('year');
            const course = document.getElementById('course');
            const branch = document.getElementById('branch');
            const sectionsDropdown = document.getElementById('sections');
            const labsContainer = document.getElementById('labs-container');

            // Function to fetch and update sections and labs
            function fetchDetails() {
                // Check if all fields are selected
                if (year.value && course.value && branch.value) {
                    // Prepare data for AJAX request
                    const data = new FormData();
                    data.append('year', year.value);
                    data.append('course', course.value);
                    data.append('branch', branch.value);

                    // Create AJAX request to fetch details
                    fetch('', {
                        method: 'POST',
                        body: data
                    })
                    .then(response => response.json())
                    .then(data => {
                        // Clear previous options
                        sectionsDropdown.innerHTML = '<option value="" disabled selected>Select Section</option>';
                        labsContainer.innerHTML = '';

                        // Populate sections dropdown
                        data.sections.forEach(function(section) {
                            const option = document.createElement('option');
                            option.value = section;
                            option.textContent = section;
                            sectionsDropdown.appendChild(option);
                        });

                        // Display lab names as text
                        data.labs.forEach(function(lab) {
                            const p = document.createElement('p');
                            p.textContent = lab;
                            labsContainer.appendChild(p);
                        });
                    })
                    .catch(error => console.error('Error:', error));
                }
            }

            // Add event listeners to trigger fetch when selections are made
            year.addEventListener('change', fetchDetails);
            course.addEventListener('change', fetchDetails);
            branch.addEventListener('change', fetchDetails);
        });
    </script>
</body>
</html>
