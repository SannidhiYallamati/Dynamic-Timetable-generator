<?php
// Start the session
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

// Handle AJAX request for sections and labs
if (isset($_POST['year']) && isset($_POST['course']) && isset($_POST['branch']) && !isset($_POST['lab_name'])) {
    $selectedYear = $_POST['year'];
    $selectedCourse = $_POST['course'];
    $selectedBranch = $_POST['branch'];

    // Initialize arrays to store results
    $sectionsOptions = [];
    $labsOptions = [];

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

    $stmtSections->close();
    $stmtLabs->close();

    echo json_encode([
        'sections' => $sectionsOptions,
        'labs' => $labsOptions
    ]);
    exit(); 
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['lab_name'])) {
    // Basic validation
    if (empty($_POST['year']) || empty($_POST['course']) || empty($_POST['branch']) || empty($_POST['section'])) {
        die("Required fields are missing");
    }

    $year = $_POST['year'];
    $course = $_POST['course'];
    $branch = $_POST['branch'];
    $section = $_POST['section'];
    
    // Initialize arrays
    $lab_names = (array)$_POST['lab_name'];
    $hours = (array)$_POST['hours'];
    $rooms = (array)$_POST['room'];
    $days = (array)$_POST['day'];
    
    // Prepare the SQL statement
    $sql = "INSERT INTO schedule_details (year, course, branch, section, lab_name, hours, room, day)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        die("Prepare failed: " . $conn->error);
    }
    
    $success = true;
    $errors = [];
    
    // Process each lab
    for ($i = 0; $i < count($lab_names); $i++) {
        $lab_name = $lab_names[$i];
        $hour = $hours[$i]; // No need for str_replace as we handle it in JS
        $room = $rooms[$i];
        $day = $days[$i];
        
        $stmt->bind_param("ssssssss", $year, $course, $branch, $section, $lab_name, $hour, $room, $day);
        
        if (!$stmt->execute()) {
            $success = false;
            $errors[] = $stmt->error;
        }
    }
    
    $stmt->close();
    
    if ($success) {
        echo "Schedule saved successfully!";
    } else {
        echo "Error saving schedule: " . implode(", ", $errors);
    }
    
    exit();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Academic Details - Dynamic Form</title>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            background-color: #f4f7fa;
            margin: 0;
            padding: 0;
            color: #333;
        }
        .container {
            max-width: 800px;
            margin: 50px auto;
            background-color: #fff;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        h2 {
            text-align: center;
            color: #4CAF50;
            font-size: 24px;
            margin-bottom: 20px;
        }
        label, select, button {
            font-size: 16px;
            margin-bottom: 20px;
            width: 100%;
        }
        select {
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        button {
            background-color: #4CAF50;
            color: white;
            border: none;
            padding: 12px;
            cursor: pointer;
            border-radius: 4px;
            font-weight: bold;
            margin-top: 10px;
        }
        button:hover {
            background-color: #45a049;
        }
        .checkbox-group {
            margin-bottom: 20px;
        }
        .output {
            background: #f9f9f9;
            padding: 15px;
            border: 1px solid #ddd;
            border-radius: 4px;
            margin-top: 20px;
        }
        #labs span {
            display: inline-block;
            margin-right: 15px;
            margin-bottom: 10px;
            padding: 5px 10px;
            background: #e9f7ef;
            border-radius: 4px;
        }
        #lab-room-selection {
            margin-top: 20px;
        }
        #lab-room-selection select {
            margin-bottom: 15px;
            width: 100%;
        }
        #lab-room-selection h3 {
            margin-bottom: 10px;
            color: #2e7d32;
        }
        .back-btn {
            position: fixed;
            bottom: 20px;
            left: 20px;
            padding: 10px 20px;
            background-color: #28a745;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-size: 16px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .back-btn:hover {
            background-color: #218838;
        }
        input[type="checkbox"] {
            margin-right: 5px;
        }
        label.checkbox-label {
            display: inline-block;
            margin-right: 15px;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
    <!-- Back button -->
    <a href="atpage.html" class="back-btn">Back</a>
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
                <option value="AI">Artificial Intelligence</option>
                <option value="DS">Data Science</option>
                <option value="ML">Machine Learning</option>
                <option value="CyberSecurity">Cyber Security</option>
                <option value="CloudComputing">Cloud Computing</option>
                <option value="AIML">Artificial Intelligence & Machine Learning</option>
                <option value="AIDS">Artificial Intelligence & Data Science</option>
            </select><br>

            <div id="sections" class="checkbox-group">
                <h3>Sections</h3>
                <select id="sections-dropdown" name="section" required>
                    <option value="" disabled selected>Select Section</option>
                </select>
            </div>

            <div id="labs" class="checkbox-group">
                <h3>Labs</h3>
            </div>

            <button type="button" id="next-btn">Next</button>
        </form>

        <div id="special-hours" style="display:none;">
            <h2>Special Hours Scheduling</h2>
            <div id="lab-room-selection"></div>
            <button type="button" id="submit-btn">Submit</button>
        </div>
    </div>

    <script>
        document.querySelectorAll('select').forEach((el) => {
            el.addEventListener('change', async () => {
                const year = document.getElementById('year').value;
                const course = document.getElementById('course').value;
                const branch = document.getElementById('branch').value;

                if (year && course && branch) {
                    const formData = new FormData();
                    formData.append('year', year);
                    formData.append('course', course);
                    formData.append('branch', branch);

                    try {
                        const response = await fetch(window.location.href, {
                            method: 'POST',
                            body: formData
                        });
                        const data = await response.json();

                        const sectionsDropdown = document.getElementById('sections-dropdown');
                        const selectedSection = sectionsDropdown.value;
                        sectionsDropdown.innerHTML = '<option value="" disabled selected>Select Section</option>';
                        if (data.sections?.length > 0) {
                            data.sections.forEach((section) => {
                                const option = document.createElement('option');
                                option.value = section;
                                option.textContent = section;
                                sectionsDropdown.appendChild(option);
                            });
                        } else {
                            sectionsDropdown.innerHTML += '<option disabled>No sections available</option>';
                        }

                        if (selectedSection) {
                            sectionsDropdown.value = selectedSection;
                        }

                        const labsContainer = document.getElementById('labs');
                        labsContainer.innerHTML = '<h3>Labs</h3>';
                        if (data.labs?.length > 0) {
                            data.labs.forEach((lab) => {
                                const labSpan = document.createElement('span');
                                labSpan.textContent = lab;
                                labSpan.style.marginRight = '10px';
                                labsContainer.appendChild(labSpan);
                            });
                        } else {
                            labsContainer.innerHTML += '<p>No labs available.</p>';
                        }
                    } catch (error) {
                        console.error('Error fetching data:', error);
                    }
                }
            });
        });

        document.getElementById('next-btn').addEventListener('click', () => {
            const labRoomSelection = document.getElementById('lab-room-selection');
            
            if (document.getElementById('special-hours').style.display === 'block') {
                return;
            }

            labRoomSelection.innerHTML = '';

            const labsContainer = document.getElementById('labs');
            const labs = Array.from(labsContainer.getElementsByTagName('span'));

            labs.forEach((lab, index) => {
                const labTitle = document.createElement('h3');
                labTitle.textContent = lab.textContent;
                labRoomSelection.appendChild(labTitle);

                const hourContainer = document.createElement('div');
                hourContainer.id = `hour-selection-${index + 1}`;
                hourContainer.style.marginBottom = '15px';

                const hourSelectContainer = document.createElement('div');
                hourSelectContainer.style.marginBottom = '10px';

                const hoursLabel = document.createElement('label');
                hoursLabel.textContent = 'Select Hours:';
                hourSelectContainer.appendChild(hoursLabel);

                for (let hour = 1; hour <= 7; hour++) {
                    const hourLabel = document.createElement('label');
                    hourLabel.className = 'checkbox-label';
                    hourLabel.textContent = `Hour ${hour}`;
                    const hourCheckbox = document.createElement('input');
                    hourCheckbox.type = 'checkbox';
                    hourCheckbox.name = `Hour${index + 1}[]`;
                    hourCheckbox.value = `hour ${hour}`;
                    hourCheckbox.dataset.hour = hour;

                    hourCheckbox.addEventListener('change', (e) => {
                        const selectedHours = Array.from(hourContainer.querySelectorAll('input[type="checkbox"]:checked'))
                            .map(chk => parseInt(chk.dataset.hour));
                        if (selectedHours.length > 1) {
                            const sortedHours = selectedHours.sort((a, b) => a - b);
                            for (let i = 0; i < sortedHours.length - 1; i++) {
                                if (sortedHours[i + 1] !== sortedHours[i] + 1) {
                                    alert("You can only select consecutive hours!");
                                    e.target.checked = false;
                                    return;
                                }
                            }
                        }
                    });

                    hourLabel.prepend(hourCheckbox);
                    hourSelectContainer.appendChild(hourLabel);
                }
                
                hourContainer.appendChild(hourSelectContainer);
                labRoomSelection.appendChild(hourContainer);

                const roomSelect = document.createElement('select');
                roomSelect.name = `room${index + 1}`;
                roomSelect.innerHTML = `
                    <option value="" disabled selected>Select Room</option>
                    <option value="Room 15,16">Room 15,16</option>
                    <option value="Room 9">Room 9</option>
                    <option value="Room 5,6">Room 5,6</option>
                `;
                labRoomSelection.appendChild(roomSelect);

                const daySelect = document.createElement('select');
                daySelect.name = `day${index + 1}`;
                daySelect.innerHTML = `
                    <option value="" disabled selected>Select Day</option>
                    <option value="Monday">Monday</option>
                    <option value="Tuesday">Tuesday</option>
                    <option value="Wednesday">Wednesday</option>
                    <option value="Thursday">Thursday</option>
                    <option value="Friday">Friday</option>
                    <option value="Saturday">Saturday</option>
                `;
                labRoomSelection.appendChild(daySelect);
            });

            document.getElementById('special-hours').style.display = 'block';
        });

        document.getElementById('submit-btn').addEventListener('click', async () => {
            const year = document.getElementById('year').value;
            const course = document.getElementById('course').value;
            const branch = document.getElementById('branch').value;
            const section = document.getElementById('sections-dropdown').value;

            const labTitles = document.querySelectorAll('#lab-room-selection h3');
            
            const formData = new FormData();
            formData.append('year', year);
            formData.append('course', course);
            formData.append('branch', branch);
            formData.append('section', section);

            labTitles.forEach((labTitle, index) => {
                const labName = labTitle.textContent;
                const hourSelection = document.getElementById(`hour-selection-${index + 1}`);
                const selectedHours = Array.from(hourSelection.querySelectorAll('input[type="checkbox"]:checked'))
                    .map(checkbox => checkbox.value);
                const room = document.querySelector(`select[name="room${index + 1}"]`).value;
                const day = document.querySelector(`select[name="day${index + 1}"]`).value;

                formData.append('lab_name[]', labName);
                formData.append('hours[]', selectedHours.join(', ')); // Key modification - added space
                formData.append('room[]', room);
                formData.append('day[]', day);
            });

            try {
                const response = await fetch(window.location.href, {
                    method: 'POST',
                    body: formData
                });
                const result = await response.text();
                alert(result);
                
                if (result.includes("successfully")) {
                    document.getElementById('academic-form').reset();
                    document.getElementById('special-hours').style.display = 'none';
                    document.getElementById('lab-room-selection').innerHTML = '';
                }
            } catch (error) {
                console.error('Error:', error);
                alert('An error occurred while saving the schedule.');
            }
        });
    </script>
</body>
</html>