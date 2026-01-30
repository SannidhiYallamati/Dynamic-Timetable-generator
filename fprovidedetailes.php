<?php
// Start the session to retrieve logged-in user details
session_start();

// Database connection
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

$sectionsOptions = [];
$labsOptions = [];
$specialHoursOptions = [];
$subjectsOptions = [];
$facultyName = '';  // Initialize faculty name
$employeeId = '';   // Initialize employee ID

// Check if user is logged in and retrieve employee details
if (isset($_SESSION['employee_id'])) {
    $employee_id = $_SESSION['employee_id'];  // Assuming employee_id is stored in the session

    // Query to fetch faculty name based on employee_id
    $sqlFaculty = "SELECT fname FROM faculty WHERE employee_id = ?";
    $stmtFaculty = $conn->prepare($sqlFaculty);
    $stmtFaculty->bind_param("s", $employee_id);
    $stmtFaculty->execute();
    $resultFaculty = $stmtFaculty->get_result();

    if ($resultFaculty->num_rows > 0) {
        $rowFaculty = $resultFaculty->fetch_assoc();
        $facultyName = $rowFaculty['fname'];  // Store the faculty name
    }

    // Store employee ID for display
    $employeeId = $employee_id;

    $stmtFaculty->close();
} else {
    // Redirect to login page if not logged in
    header('Location: login.php');
    exit();
}

// Step 2: Check if it's an AJAX request for fetching options
if (isset($_POST['year']) && isset($_POST['course']) && isset($_POST['branch'])) {
    $selectedYear = $_POST['year'];
    $selectedCourse = $_POST['course'];
    $selectedBranch = $_POST['branch'];

    // Query to fetch sections
    $sqlSections = "SELECT sec1, sec2, sec3, sec4, sec5, sec6, sec7, sec8 
                    FROM section_details 
                    WHERE year = ? AND course = ? AND branch = ?";
    $stmtSections = $conn->prepare($sqlSections);
    $stmtSections->bind_param("sss", $selectedYear, $selectedCourse, $selectedBranch);
    $stmtSections->execute();
    $resultSections = $stmtSections->get_result();

    if ($resultSections->num_rows > 0) {
        $rowSections = $resultSections->fetch_assoc();
        for ($i = 1; $i <= 8; $i++) {
            $sec = "sec" . $i;
            if (!empty($rowSections[$sec])) {
                $sectionsOptions[] = $rowSections[$sec];
            }
        }
    }

    // Query to fetch labs
    $sqlLabs = "SELECT lab1, lab2, lab3, lab4 
                FROM lab_details 
                WHERE year = ? AND course = ? AND branch = ?";
    $stmtLabs = $conn->prepare($sqlLabs);
    $stmtLabs->bind_param("sss", $selectedYear, $selectedCourse, $selectedBranch);
    $stmtLabs->execute();
    $resultLabs = $stmtLabs->get_result();

    if ($resultLabs->num_rows > 0) {
        $rowLabs = $resultLabs->fetch_assoc();
        for ($i = 1; $i <= 4; $i++) {
            $lab = "lab" . $i;
            if (!empty($rowLabs[$lab])) {
                $labsOptions[] = $rowLabs[$lab];
            }
        }
    }

    // Query to fetch special hours
    $sqlSpecialHours = "SELECT hour1, hour2, hour3, hour4 
                        FROM special_hours 
                        WHERE year = ? AND course = ? AND branch = ?";
    $stmtSpecialHours = $conn->prepare($sqlSpecialHours);
    $stmtSpecialHours->bind_param("sss", $selectedYear, $selectedCourse, $selectedBranch);
    $stmtSpecialHours->execute();
    $resultSpecialHours = $stmtSpecialHours->get_result();

    if ($resultSpecialHours->num_rows > 0) {
        $rowSpecialHours = $resultSpecialHours->fetch_assoc();
        for ($i = 1; $i <= 4; $i++) {
            $hour = "hour" . $i;
            if (!empty($rowSpecialHours[$hour])) {
                $specialHoursOptions[] = $rowSpecialHours[$hour];
            }
        }
    }

    // Query to fetch subjects
    $sqlSubjects = "SELECT sub1, sub2, sub3, sub4, sub5, sub6, sub7, sub8 
                    FROM subject_details 
                    WHERE year = ? AND course = ? AND branch = ?";
    $stmtSubjects = $conn->prepare($sqlSubjects);
    $stmtSubjects->bind_param("sss", $selectedYear, $selectedCourse, $selectedBranch);
    $stmtSubjects->execute();
    $resultSubjects = $stmtSubjects->get_result();

    if ($resultSubjects->num_rows > 0) {
        $rowSubjects = $resultSubjects->fetch_assoc();
        for ($i = 1; $i <= 8; $i++) {
            $subject = "sub" . $i;
            if (!empty($rowSubjects[$subject])) {
                $subjectsOptions[] = $rowSubjects[$subject];
            }
        }
    }

    $stmtSections->close();
    $stmtLabs->close();
    $stmtSpecialHours->close();
    $stmtSubjects->close();

    echo json_encode([
        'sections' => $sectionsOptions,
        'labs' => $labsOptions,
        'special_hours' => $specialHoursOptions,
        'subjects' => $subjectsOptions
    ]);
    exit();
}

// Handle form submission for inserting data into staff_details
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $year = $_POST['year'] ?? '';
    $course = $_POST['course'] ?? '';
    $branch = $_POST['branch'] ?? '';
    
    // Collect dynamically selected sections
    $sections = isset($_POST['sections']) ? implode(',', $_POST['sections']) : ''; // Get the selected sections
    $labs = isset($_POST['labs']) ? implode(',', $_POST['labs']) : '';
    $specialHours = isset($_POST['special_hours']) ? implode(',', $_POST['special_hours']) : '';
    $subjects = isset($_POST['subjects']) ? implode(',', $_POST['subjects']) : '';

    // Insert data into the staff_details table
    $sqlInsert = "INSERT INTO `staff_details` 
                    (employee_id, faculty_name, year, course, branch, sections, labs, special_hours, subjects)
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmtInsert = $conn->prepare($sqlInsert);
    $stmtInsert->bind_param("ssssssssss", $employeeId, $facultyName, $year, $course, $branch, $sections, $labs, $specialHours, $subjects);

    if ($stmtInsert->execute()) {
        echo "<div class='message success'>Data inserted successfully into the staff details table.</div>";
        echo "<div class='button-container'><a href='fsubmit_details.php' class='link'>View the inserted data</a></div>";
    } else {
        echo "<div class='message error'>Error inserting data: " . $stmtInsert->error . "</div>";
    }
    $stmtInsert->close();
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
        /* Reset some default styles */
        body, h2, form {
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
        }

        /* Container for the entire page */
        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f4f4f9;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        /* Heading style */
        h2 {
            text-align: center;
            color: #333;
            font-size: 24px;
            margin-bottom: 30px;
        }

        /* Form layout */
        form {
            display: flex;
            flex-direction: column;
        }

        /* Label style */
        label {
            margin: 10px 0 5px;
            font-weight: bold;
        }

        /* Input and select fields */
        input[type="text"], select {
            padding: 8px;
            margin-bottom: 20px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 16px;
        }

        /* Select elements inside form */
        select {
            cursor: pointer;
        }

        /* Grouped checkboxes */
        .checkbox-group {
            margin-bottom: 20px;
        }

        .checkbox-group h3 {
            font-size: 18px;
            margin-bottom: 10px;
            color: #333;
        }

        /* Submit button */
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

        /* Styling for radio and checkbox labels */
        .checkbox-group label {
            display: block;
            margin: 5px 0;
            font-size: 16px;
            color: #555;
        }

        .checkbox-group input {
            margin-right: 8px;
        }

        /* For the year, course, and branch dropdown */
        select:focus, input[type="text"]:focus {
            outline: none;
            border-color: #4CAF50;
        }

        /* Style for the radio buttons */
        .radio-group label {
            margin: 10px 0;
            font-size: 16px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Academic Details - Select Details</h2>
        
        <div class="faculty-info">
            <p><strong>Employee ID:</strong> <?php echo $employeeId; ?></p>
            <p><strong>Faculty Name:</strong> <?php echo $facultyName; ?></p>
        </div>
        
        <form action="fsubmit_details.php" method="POST">
            <!-- Form Inputs for Year, Course, Branch, and dynamically populated options -->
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
            </select>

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
            </select>

            <div class="checkbox-group">
                <h3>Sections:</h3>
                <div id="sections"></div>
            </div>

            <div class="checkbox-group">
                <h3>Labs:</h3>
                <div id="labs"></div>
            </div>

            <div class="checkbox-group">
                <h3>Special Hours:</h3>
                <div id="special_hours"></div>
            </div>

            <div class="checkbox-group">
                <h3>Subjects:</h3>
                <div id="subjects"></div>
            </div>

            <button type="submit">Submit</button>
        </form>
    </div>

    <script>
        // Handle changes in select dropdowns
        document.querySelectorAll('select').forEach((el) =>
            el.addEventListener('change', async () => {
                const year = document.getElementById('year').value;
                const course = document.getElementById('course').value;
                const branch = document.getElementById('branch').value;

                if (year && course && branch) {
                    const formData = new FormData();
                    formData.append('year', year);
                    formData.append('course', course);
                    formData.append('branch', branch);

                    // Fetch data for sections, labs, etc.
                    const response = await fetch('', { method: 'POST', body: formData });
                    const data = await response.json();

                    // Populate the sections dynamically (radio buttons for sections)
                    const container = document.getElementById('sections');
                    container.innerHTML = ''; // Clear previous sections
                    data.sections.forEach((section, i) => {
                        const id = `section-${i}`;
                        container.innerHTML += `
                            <label for="${id}">
                                <input id="${id}" type="radio" name="sections" value="${section}">
                                ${section}
                            </label>
                        `;
                    });

                    // Dynamically populate labs, special hours, and subjects if needed
                    // Example: Populate labs
                    const labsContainer = document.getElementById('labs');
                    labsContainer.innerHTML = '';
                    data.labs.forEach((lab, i) => {
                        const id = `lab-${i}`;
                        labsContainer.innerHTML += `
                            <label for="${id}">
                                <input type="checkbox" name="labs[]" id="${id}" value="${lab}"> ${lab}
                            </label>
                        `;
                    });

                    // Similarly, populate special hours and subjects
                    // Example for special hours
                    const specialHoursContainer = document.getElementById('special_hours');
                    specialHoursContainer.innerHTML = '';
                    data.special_hours.forEach((hour, i) => {
                        const id = `special_hour-${i}`;
                        specialHoursContainer.innerHTML += `
                            <label for="${id}">
                                <input type="checkbox" name="special_hours[]" id="${id}" value="${hour}"> ${hour}
                            </label>
                        `;
                    });

                    // Example for subjects
                    const subjectsContainer = document.getElementById('subjects');
                    subjectsContainer.innerHTML = '';
                    data.subjects.forEach((subject, i) => {
                        const id = `subject-${i}`;
                        subjectsContainer.innerHTML += `
                            <label for="${id}">
                                <input type="checkbox" name="subjects[]" id="${id}" value="${subject}"> ${subject}
                            </label>
                        `;
                    });
                }
            })
        );

        // Ensure section is selected before submitting
        document.querySelector('form').addEventListener('submit', function (e) {
            if (!document.querySelector('input[name="sections"]:checked')) {
                alert("Please select a section.");
                e.preventDefault();
            }
        });
    </script>
</body>
</html>

