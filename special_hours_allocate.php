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

// Handle the form submission and fetch special hours or sections
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data
    $year = $_POST['year'];
    $course = $_POST['course'];
    $branch = $_POST['branch'];
    $special_hour = isset($_POST['special_hour']) ? $_POST['special_hour'] : null;
    $employeeName = $_POST['employeeName'] ?? '';  // Added Employee Name
    $sections = isset($_POST['sections']) ? $_POST['sections'] : []; // Get selected sections

    // Handle insertion if special hour and employee are provided
    if (!empty($special_hour) && !empty($employeeName)) {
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
        $stmt = $conn->prepare("INSERT INTO special_hours_allocate (year, course, special_hour, employee_name, section_1, section_2, section_3) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssss", $year, $course, $special_hour, $employeeName, $sections[0], $sections[1], $sections[2]);
        $stmt->execute();

        echo "Data successfully submitted.";
    }

    // Fetch special hours if special_hour is not selected
    if (!$special_hour) {
        // Fetch special hours based on year, course, and branch
        $sql = "SELECT * FROM special_hours WHERE year = ? AND course = ? AND branch = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $year, $course, $branch);
        $stmt->execute();
        $result = $stmt->get_result();

        // If special hours are found, return them as JSON
        if ($result->num_rows > 0) {
            $special_hours = [];
            while ($row = $result->fetch_assoc()) {
                // Loop through columns 'hour1', 'hour2', etc.
                for ($i = 1; $i <= 8; $i++) {  // Assuming a maximum of 8 hours
                    if (!empty($row['hour' . $i])) {
                        $special_hours[] = $row['hour' . $i];
                    }
                }
            }
            echo json_encode($special_hours); // Return special hours as JSON
        } else {
            echo json_encode([]); // No special hours found
        }
    }

    // Fetch sections if special_hour is selected
    if ($special_hour) {
        // First, fetch the sections already allocated for the special hour
        $sql = "SELECT section_1, section_2, section_3 FROM special_hours_allocate WHERE year = ? AND course = ? AND special_hour = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $year, $course, $special_hour);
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

        // Fetch available sections for the special hour
        $sql = "SELECT DISTINCT branch FROM special_hours WHERE year = ? AND course = ? AND (hour1 = ? OR hour2 = ? OR hour3 = ? OR hour4 = ? OR hour5 = ? OR hour6 = ? OR hour7 = ? OR hour8 = ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssssssss", $year, $course, $special_hour, $special_hour, $special_hour, $special_hour, $special_hour, $special_hour, $special_hour, $special_hour);
        $stmt->execute();
        $result = $stmt->get_result();

        // Fetch sections for each branch and count them
        if ($result->num_rows > 0) {
            $sections = [];
            $sectionsCount = 0;
            while ($row = $result->fetch_assoc()) {
                // For each branch that is linked to the special hour, fetch sections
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
    <title>Allocate Special Hours to Employee</title>
    <style>
        body, h2, form {
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f4f4f9;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        h2 {
            text-align: center;
            color: #333;
            font-size: 24px;
            margin-bottom: 30px;
        }

        form {
            display: flex;
            flex-direction: column;
        }

        label {
            margin: 10px 0 5px;
            font-weight: bold;
        }

        input[type="text"], select {
            padding: 8px;
            margin-bottom: 20px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 16px;
        }

        select {
            cursor: pointer;
        }

        button[type="submit"] {
            padding: 12px 20px;
            background-color: #4CAF50;
            color: white;
            font-size: 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            align-self: center;
            margin-top: 20px;
        }

        button[type="submit"]:hover {
            background-color: #45a049;
        }

        .section-count {
            margin-top: 20px;
            font-weight: bold;
        }

        .sections-checkboxes {
            margin-top: 10px;
        }

        .sections-checkboxes label {
            margin-right: 20px;
        }
    </style>
    <script>
        // Function to fetch special hours based on the selected Year, Course, and Branch
        function fetchSpecialHours() {
            var year = document.getElementById("year").value;
            var course = document.getElementById("course").value;
            var branch = document.getElementById("branch").value;

            if (year && course && branch) {
                // Create an AJAX request to fetch special hours
                var xhr = new XMLHttpRequest();
                xhr.open("POST", "", true); // Post to the same page
                xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
                xhr.onreadystatechange = function() {
                    if (xhr.readyState == 4 && xhr.status == 200) {
                        var special_hours = JSON.parse(xhr.responseText);
                        var specialHourSelect = document.getElementById("special_hour");

                        // Clear previous special hours
                        specialHourSelect.innerHTML = "<option value='' disabled selected>Select Special Hour</option>";

                        if (special_hours.length > 0) {
                            // Populate the special hour dropdown with fetched special hours
                            special_hours.forEach(function(hour) {
                                var option = document.createElement("option");
                                option.value = hour;
                                option.textContent = hour;
                                specialHourSelect.appendChild(option);
                            });
                        } else {
                            var option = document.createElement("option");
                            option.value = '';
                            option.textContent = 'No special hours found';
                            specialHourSelect.appendChild(option);
                        }
                    }
                };
                xhr.send("year=" + year + "&course=" + course + "&branch=" + branch);
            }
        }

        // Function to fetch sections and display checkboxes based on the selected Year, Course, Branch, and Special Hour
        function fetchSections() {
            var year = document.getElementById("year").value;
            var course = document.getElementById("course").value;
            var branch = document.getElementById("branch").value;
            var special_hour = document.getElementById("special_hour").value;

            if (special_hour && year && course && branch) {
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
                xhr.send("year=" + year + "&course=" + course + "&branch=" + branch + "&special_hour=" + special_hour);
            }
        }
    </script>
</head>
<body>

<div class="container">
    <h2>Allocate Special Hours to Employee</h2>
    <form method="POST">
        <label for="employeeName">Employee Name:</label>
        <select id="employeeName" name="employeeName" required>
            <option value="" disabled selected>Select Employee</option>
            <?php foreach ($employeeNames as $employee) { ?>
                <option value="<?= $employee ?>"><?= $employee ?></option>
            <?php } ?>
        </select>

        <label for="year">Year:</label>
        <select id="year" name="year" onchange="fetchSpecialHours()" required>
            <option value="" disabled selected>Select Year</option>
                <option value="1st Year">1st Year</option>
                <option value="2nd Year">2nd Year</option>
                <option value="3rd Year">3rd Year</option>
                <option value="4th Year">4th Year</option>
            </select>

        <label for="course">Course:</label>
        <select id="course" name="course" onchange="fetchSpecialHours()" required>
            <option value="" disabled selected>Select Course</option>
                <option value="BTech">B.Tech</option>
                <option value="MTech">M.Tech</option>
                <option value="BSc">B.Sc</option>
                <option value="MSc">M.Sc</option>
                <option value="MCA">MCA</option>
            </select>

        <label for="branch">Branch:</label>
        <select id="branch" name="branch" onchange="fetchSpecialHours()" required>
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

        <label for="special_hour">Special Hour:</label>
        <select id="special_hour" name="special_hour" onchange="fetchSections()" required>
            <option value="" disabled selected>Select Special Hour</option>
        </select>

        <div class="section-count" id="sections-count">Number of Sections: 0</div>
        
        <div class="sections-checkboxes" id="sections-checkboxes"></div>

        <button type="submit">Submit</button>
    </form>
</div>

</body>
</html>

