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

// Handle the form submission and fetch labs or sections
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data
    $year = $_POST['year'];
    $course = $_POST['course'];
    $branch = $_POST['branch'];
    $lab = isset($_POST['lab']) ? $_POST['lab'] : null;
    $employeeName = $_POST['employeeName'] ?? '';  // Added Employee Name
    $sections = isset($_POST['sections']) ? $_POST['sections'] : []; // Get selected sections

    // Handle insertion if lab and employee are provided
    if (!empty($lab) && !empty($employeeName)) {
        // Ensure no more than 3 sections are selected
        if (count($sections) > 3) {
            echo "You can only select up to 3 sections.";
            exit;
        }

        // Pad the sections array to ensure it has 3 elements (null for missing ones)
        while (count($sections) < 3) {
            $sections[] = null;
        }

        // Prepare the insert statement
        $stmt = $conn->prepare("INSERT INTO lab_allocate (year, course, lab, employee_name, section_1, section_2, section_3) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssss", $year, $course, $lab, $employeeName, $sections[0], $sections[1], $sections[2]);
        $stmt->execute();

        echo "Data successfully submitted.";
    }

    // Fetch labs if lab is not selected
    if (!$lab) {
        // Fetch labs based on year, course, and branch
        $sql = "SELECT * FROM lab_details WHERE year = ? AND course = ? AND branch = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $year, $course, $branch);
        $stmt->execute();
        $result = $stmt->get_result();

        // If labs are found, return them as JSON
        if ($result->num_rows > 0) {
            $labs = [];
            while ($row = $result->fetch_assoc()) {
                // Loop through columns 'lab1', 'lab2', etc.
                for ($i = 1; $i <= 8; $i++) {  // Assuming a maximum of 8 labs
                    if (!empty($row['lab' . $i])) {
                        $labs[] = $row['lab' . $i];
                    }
                }
            }
            echo json_encode($labs); // Return labs as JSON
        } else {
            echo json_encode([]); // No labs found
        }
    }

    // Fetch sections if lab is selected
    if ($lab) {
        // First, fetch the sections already allocated for the lab
        $sql = "SELECT section_1, section_2, section_3 FROM lab_allocate WHERE year = ? AND course = ? AND lab = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $year, $course, $lab);
        $stmt->execute();
        $result = $stmt->get_result();

        // Initialize the array of already allocated sections
        $allocatedSections = [];
        while ($row = $result->fetch_assoc()) {
            for ($i = 1; $i <= 3; $i++) {
                if (!empty($row['section_' . $i])) {
                    $allocatedSections[] = $row['section_' . $i];
                }
            }
        }

        // Fetch available sections for the lab
        $sql = "SELECT DISTINCT branch FROM lab_details WHERE year = ? AND course = ? AND (lab1 = ? OR lab2 = ? OR lab3 = ? OR lab4 = ? OR lab5 = ? OR lab6 = ? OR lab7 = ? OR lab8 = ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssssssss", $year, $course, $lab, $lab, $lab, $lab, $lab, $lab, $lab, $lab);
        $stmt->execute();
        $result = $stmt->get_result();

        // Fetch sections for each branch and count them
        if ($result->num_rows > 0) {
            $sections = [];
            $sectionsCount = 0;
            while ($row = $result->fetch_assoc()) {
                // For each branch that is linked to the lab, fetch sections
                $branchForSection = $row['branch'];
                $sectionSql = "SELECT * FROM section_details WHERE year = ? AND course = ? AND branch = ?";
                $sectionStmt = $conn->prepare($sectionSql);
                $sectionStmt->bind_param("sss", $year, $course, $branchForSection);
                $sectionStmt->execute();
                $sectionResult = $sectionStmt->get_result();

                // Check sections (sec1, sec2, etc.)
                while ($sectionRow = $sectionResult->fetch_assoc()) {
                    for ($i = 1; $i <= 8; $i++) {
                        if (!empty($sectionRow['sec' . $i])) {
                            $sectionName = $sectionRow['sec' . $i];
                            // Only add section if it has not been allocated yet
                            if (!in_array($sectionName, $allocatedSections)) {
                                $sections[] = $sectionName; // Add section name to array
                                $sectionsCount++; // Increment section count
                            }
                        }
                    }
                }
                $sectionStmt->close();
            }
            echo json_encode(['sections' => $sections, 'sectionsCount' => $sectionsCount]); // Return the sections and count
        } else {
            echo json_encode(['sections' => [], 'sectionsCount' => 0]); // No sections found
        }
    }

    $stmt->close();
    $conn->close();
    exit;  // Exit to prevent the rest of the HTML from rendering
}

// Fetch employee names for the dropdown
$employeeQuery = "SELECT employee_name FROM employees";
$employeeResult = $conn->query($employeeQuery);
$employeeNames = [];
if ($employeeResult->num_rows > 0) {
    while ($row = $employeeResult->fetch_assoc()) {
        $employeeNames[] = $row['employee_name'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lab Allocation</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            margin: 0;
            padding: 0;
        }
        .container {
            width: 50%;
            margin: 50px auto;
            padding: 20px;
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        h2 {
            text-align: center;
            margin-bottom: 20px;
        }
        label {
            font-weight: bold;
            margin-top: 10px;
            display: block;
        }
        select, button {
            width: 100%;
            padding: 10px;
            margin-top: 5px;
            margin-bottom: 15px;
            border-radius: 4px;
            border: 1px solid #ccc;
            font-size: 16px;
        }
        button {
            background-color: #28a745;
            color: white;
            border: none;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        button:hover {
            background-color: #218838;
        }
        .section-count {
            font-weight: bold;
        }
        .sections-checkboxes {
            margin-top: 20px;
        }
        .sections-checkboxes label {
            display: block;
            margin: 5px 0;
        }
    </style>
    <script>
        // Function to fetch labs based on the selected Year, Course, and Branch
        function fetchLabs() {
            var year = document.getElementById("year").value;
            var course = document.getElementById("course").value;
            var branch = document.getElementById("branch").value;

            if (year && course && branch) {
                // Create an AJAX request to fetch labs
                var xhr = new XMLHttpRequest();
                xhr.open("POST", "", true); // Post to the same page
                xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
                xhr.onreadystatechange = function() {
                    if (xhr.readyState == 4 && xhr.status == 200) {
                        var labs = JSON.parse(xhr.responseText);
                        var labSelect = document.getElementById("lab");

                        // Clear previous labs
                        labSelect.innerHTML = "<option value='' disabled selected>Select Lab</option>";

                        if (labs.length > 0) {
                            // Populate the lab dropdown with fetched labs
                            labs.forEach(function(lab) {
                                var option = document.createElement("option");
                                option.value = lab;
                                option.textContent = lab;
                                labSelect.appendChild(option);
                            });
                        } else {
                            var option = document.createElement("option");
                            option.value = '';
                            option.textContent = 'No labs found';
                            labSelect.appendChild(option);
                        }
                    }
                };
                xhr.send("year=" + year + "&course=" + course + "&branch=" + branch);
            }
        }

        // Function to fetch sections and display checkboxes based on the selected Year, Course, Branch, and Lab
        function fetchSections() {
            var year = document.getElementById("year").value;
            var course = document.getElementById("course").value;
            var branch = document.getElementById("branch").value;
            var lab = document.getElementById("lab").value;

            if (lab && year && course && branch) {
                // Create an AJAX request to fetch sections
                var xhr = new XMLHttpRequest();
                xhr.open("POST", "", true); // Post to the same page
                xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
                xhr.onreadystatechange = function() {
                    if (xhr.readyState == 4 && xhr.status == 200) {
                        var response = JSON.parse(xhr.responseText);
                        var sections = response.sections;
                        var sectionsCount = response.sectionsCount;

                        // Display the number of sections
                        document.getElementById("sections-count").innerText = "Number of Sections: " + sectionsCount;

                        // Display checkboxes for sections
                        var sectionContainer = document.getElementById("sections-checkboxes");
                        sectionContainer.innerHTML = ''; // Clear previous checkboxes

                        sections.forEach(function(section) {
                            var checkboxLabel = document.createElement("label");
                            var checkbox = document.createElement("input");
                            checkbox.type = "checkbox";
                            checkbox.name = "sections[]";
                            checkbox.value = section;
                            checkboxLabel.appendChild(checkbox);
                            checkboxLabel.appendChild(document.createTextNode(section));
                            sectionContainer.appendChild(checkboxLabel);
                        });

                        // Handle the maximum selection of 3 sections
                        var checkboxes = sectionContainer.getElementsByTagName("input");
                        for (var i = 0; i < checkboxes.length; i++) {
                            checkboxes[i].addEventListener("change", function() {
                                var selectedCount = document.querySelectorAll('input[name="sections[]"]:checked').length;
                                if (selectedCount > 3) {
                                    alert("You can select only up to 3 sections.");
                                    this.checked = false;
                                }
                            });
                        }
                    }
                };
                xhr.send("year=" + year + "&course=" + course + "&branch=" + branch + "&lab=" + lab);
            }
        }
    </script>
</head>
<body>

<div class="container">
    <h2>Allocate Lab to Employee</h2>
    <form method="POST">
        <label for="employeeName">Employee Name:</label>
        <select id="employeeName" name="employeeName" required>
            <option value="" disabled selected>Select Employee</option>
            <?php foreach ($employeeNames as $employee) { ?>
                <option value="<?= $employee ?>"><?= $employee ?></option>
            <?php } ?>
        </select>

        <label for="year">Year:</label>
        <select id="year" name="year" onchange="fetchLabs()" required>
            <option value="" disabled selected>Select Year</option>
            <option value="1st Year">1st Year</option>
            <option value="2nd Year">2nd Year</option>
            <option value="3rd Year">3rd Year</option>
            <option value="4th Year">4th Year</option>
        </select>

        <label for="course">Course:</label>
        <select id="course" name="course" onchange="fetchLabs()" required>
            <option value="" disabled selected>Select Course</option>
            <option value="BTech">B.Tech</option>
            <option value="MTech">M.Tech</option>
            <option value="BSc">B.Sc</option>
            <option value="MSc">M.Sc</option>
            <option value="MCA">MCA</option>
        </select>

        <label for="branch">Branch:</label>
        <select id="branch" name="branch" onchange="fetchLabs()" required>
            <option value="" disabled selected>Select Branch</option>
            <option value="CSE">Computer Science Engineering (CSE)</option>
            <option value="ECE">Electronics and Communication Engineering (ECE)</option>
            <option value="ME">Mechanical Engineering (ME)</option>
            <option value="EE">Electrical Engineering (EE)</option>
            <option value="AI">Artificial Intelligence (AI)</option>
            <option value="DS">Data Science (DS)</option>
            <option value="ML">Machine Learning (ML)</option>
            <option value="CyberSecurity">Cyber Security (CS)</option>
            <option value="CloudComputing">Cloud Computing (CC)</option>
            <option value="AIML">Artificial Intelligence & Machine Learning (AI&ML)</option>
            <option value="AIDS">Artificial Intelligence & Data Science (AI&DS)</option>
        </select>

        <label for="lab">Lab:</label>
        <select id="lab" name="lab" onchange="fetchSections()" required>
            <option value="" disabled selected>Select Lab</option>
        </select>

        <div class="section-count" id="sections-count">Number of Sections: 0</div>

        <div class="sections-checkboxes" id="sections-checkboxes"></div>

        <button type="submit">Submit</button>
    </form>
</div>

</body>
</html>
