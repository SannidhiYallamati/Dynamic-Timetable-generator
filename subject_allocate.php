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

// Handle the form submission and fetch subjects or sections
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data
    $year = $_POST['year'];
    $course = $_POST['course'];
    $branch = $_POST['branch'];
    $subject = isset($_POST['subject']) ? $_POST['subject'] : null;
    $employeeName = $_POST['employeeName'] ?? '';  // Added Employee Name
    $sections = isset($_POST['sections']) ? $_POST['sections'] : []; // Get selected sections

    // Handle insertion if subject and employee are provided
    if (!empty($subject) && !empty($employeeName)) {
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
        $stmt = $conn->prepare("INSERT INTO subject_allocate (year, course, subject, employee_name, section_1, section_2, section_3) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssss", $year, $course, $subject, $employeeName, $sections[0], $sections[1], $sections[2]);
        $stmt->execute();

        echo "Data successfully submitted.";
    }

    // Fetch subjects if subject is not selected
    if (!$subject) {
        // Fetch subjects based on year, course, and branch
        $sql = "SELECT * FROM subject_details WHERE year = ? AND course = ? AND branch = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $year, $course, $branch);
        $stmt->execute();
        $result = $stmt->get_result();

        // If subjects are found, return them as JSON
        if ($result->num_rows > 0) {
            $subjects = [];
            while ($row = $result->fetch_assoc()) {
                // Loop through columns 'sub1', 'sub2', etc.
                for ($i = 1; $i <= 8; $i++) {  // Assuming a maximum of 8 subjects
                    if (!empty($row['sub' . $i])) {
                        $subjects[] = $row['sub' . $i];
                    }
                }
            }
            echo json_encode($subjects); // Return subjects as JSON
        } else {
            echo json_encode([]); // No subjects found
        }
    }

    // Fetch sections if subject is selected
    if ($subject) {
        // First, fetch the sections already allocated for the subject
        $sql = "SELECT section_1, section_2, section_3 FROM subject_allocate WHERE year = ? AND course = ? AND subject = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $year, $course, $subject);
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

        // Fetch available sections for the subject
        $sql = "SELECT DISTINCT branch FROM subject_details WHERE year = ? AND course = ? AND (sub1 = ? OR sub2 = ? OR sub3 = ? OR sub4 = ? OR sub5 = ? OR sub6 = ? OR sub7 = ? OR sub8 = ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssssssss", $year, $course, $subject, $subject, $subject, $subject, $subject, $subject, $subject, $subject);
        $stmt->execute();
        $result = $stmt->get_result();

        // Fetch sections for each branch and count them
        if ($result->num_rows > 0) {
            $sections = [];
            $sectionsCount = 0;
            while ($row = $result->fetch_assoc()) {
                // For each branch that is linked to the subject, fetch sections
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
    <title>Academic Details</title>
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
        // Function to fetch subjects based on the selected Year, Course, and Branch
        function fetchSubjects() {
            var year = document.getElementById("year").value;
            var course = document.getElementById("course").value;
            var branch = document.getElementById("branch").value;

            if (year && course && branch) {
                // Create an AJAX request to fetch subjects
                var xhr = new XMLHttpRequest();
                xhr.open("POST", "", true); // Post to the same page
                xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
                xhr.onreadystatechange = function() {
                    if (xhr.readyState == 4 && xhr.status == 200) {
                        var subjects = JSON.parse(xhr.responseText);
                        var subjectSelect = document.getElementById("subject");

                        // Clear previous subjects
                        subjectSelect.innerHTML = "<option value='' disabled selected>Select Subject</option>";

                        if (subjects.length > 0) {
                            // Populate the subject dropdown with fetched subjects
                            subjects.forEach(function(subject) {
                                var option = document.createElement("option");
                                option.value = subject;
                                option.textContent = subject;
                                subjectSelect.appendChild(option);
                            });
                        } else {
                            var option = document.createElement("option");
                            option.value = '';
                            option.textContent = 'No subjects found';
                            subjectSelect.appendChild(option);
                        }
                    }
                };
                xhr.send("year=" + year + "&course=" + course + "&branch=" + branch);
            }
        }

        // Function to fetch sections and display checkboxes based on the selected Year, Course, Branch, and Subject
        function fetchSections() {
            var year = document.getElementById("year").value;
            var course = document.getElementById("course").value;
            var branch = document.getElementById("branch").value;
            var subject = document.getElementById("subject").value;

            if (subject && year && course && branch) {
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
                xhr.send("year=" + year + "&course=" + course + "&branch=" + branch + "&subject=" + subject);
            }
        }
    </script>
</head>
<body>

<div class="container">
    <h2>Allocate Subject to Employee</h2>
    <form method="POST">
        <label for="employeeName">Employee Name:</label>
        <select id="employeeName" name="employeeName" required>
            <option value="" disabled selected>Select Employee</option>
            <?php foreach ($employeeNames as $employee) { ?>
                <option value="<?= $employee ?>"><?= $employee ?></option>
            <?php } ?>
        </select>

        <label for="year">Year:</label>
        <select id="year" name="year" onchange="fetchSubjects()" required>
            <option value="" disabled selected>Select Year</option>
                <option value="1st Year">1st Year</option>
                <option value="2nd Year">2nd Year</option>
                <option value="3rd Year">3rd Year</option>
                <option value="4th Year">4th Year</option>
            </select>

        <label for="course">Course:</label>
        <select id="course" name="course" onchange="fetchSubjects()" required>
            <option value="" disabled selected>Select Course</option>
                <option value="BTech">B.Tech</option>
                <option value="MTech">M.Tech</option>
                <option value="BSc">B.Sc</option>
                <option value="MSc">M.Sc</option>
                <option value="MCA">MCA</option>
            </select>

        <label for="branch">Branch:</label>
        <select id="branch" name="branch" onchange="fetchSubjects()" required>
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


        <label for="subject">Subject:</label>
        <select id="subject" name="subject" onchange="fetchSections()" required>
            <option value="" disabled selected>Select Subject</option>
        </select>

        <div class="section-count" id="sections-count">Number of Sections: 0</div>
        
        <div class="sections-checkboxes" id="sections-checkboxes"></div>

        <button type="submit">Submit</button>
    </form>
</div>

</body>
</html>
