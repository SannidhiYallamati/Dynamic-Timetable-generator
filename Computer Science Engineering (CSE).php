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

// Handle AJAX request
if (isset($_POST['year']) && isset($_POST['course']) && isset($_POST['branch'])) {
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
        button {
            background-color: #4CAF50;
            color: white;
            border: none;
            padding: 10px;
            cursor: pointer;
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
    </style>
</head>
<body>
    <div class="container">
        <h2>Academic Details - Select Details</h2>
        <form id="academic-form" action="lab_scheduling.php" method="POST">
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
            </div>

            <div id="labs" class="checkbox-group">
                <h3>Labs</h3>
            </div>

            <button type="button" id="next-btn">Next</button>
        </form>

        <div id="room-scheduling" style="display:none;">
            <h2>Room Scheduling</h2>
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

                const sectionsContainer = document.getElementById('sections');
                sectionsContainer.innerHTML = <h3>Sections</h3>;
                if (data.sections?.length > 0) {
                    const sectionsSelect = document.createElement('select');
                    sectionsSelect.id = "sections-dropdown";
                    sectionsSelect.name = "section";
                    data.sections.forEach((section) => {
                        const option = document.createElement('option');
                        option.value = section;
                        option.textContent = section;
                        sectionsSelect.appendChild(option);
                    });
                    sectionsContainer.appendChild(sectionsSelect);
                } else {
                    sectionsContainer.innerHTML += <p>No sections available.</p>;
                }

                const labsContainer = document.getElementById('labs');
                labsContainer.innerHTML = <h3>Labs</h3>;
                if (data.labs?.length > 0) {
                    data.labs.forEach((lab) => {
                        const labSpan = document.createElement('span');
                        labSpan.textContent = lab;
                        labSpan.style.marginRight = '10px';
                        labsContainer.appendChild(labSpan);
                    });
                } else {
                    labsContainer.innerHTML += <p>No labs available.</p>;
                }
            } catch (error) {
                console.error('Error fetching data:', error);
            }
        }
    });
});

document.getElementById('next-btn').addEventListener('click', () => {
    const labsContainer = document.getElementById('labs');
    const labRoomSelection = document.getElementById('lab-room-selection');
    labRoomSelection.innerHTML = '';
    const labs = Array.from(labsContainer.getElementsByTagName('span'));
    labs.forEach((lab, index) => {
        const labTitle = document.createElement('h3');
        labTitle.textContent = Allocate Room and Hours for ${lab.textContent};
        labRoomSelection.appendChild(labTitle);

        const roomSelect = document.createElement('select');
        roomSelect.name = room${index + 1};
        roomSelect.innerHTML = 
            <option value="" disabled selected>Select Room</option>
            <option value="Room 15,16">Room 15,16</option>
            <option value="Room 9">Room 9</option>
            <option value="Room 5,6">Room 5,6</option>
        ;
        labRoomSelection.appendChild(roomSelect);

        const hourSelect = document.createElement('select');
        hourSelect.name = hour${index + 1};
        hourSelect.innerHTML = 
            <option value="" disabled selected>Select Hour</option>
            <option value="1">1</option>
            <option value="2">2</option>
            <option value="3">3</option>
            <option value="4">4</option>
            <option value="5">5</option>
            <option value="6">6</option>
            <option value="7">7</option>
        ;
        labRoomSelection.appendChild(hourSelect);

        const daySelect = document.createElement('select');
        daySelect.name = day${index + 1};
        daySelect.innerHTML = 
            <option value="" disabled selected>Select Day</option>
            <option value="Monday">Monday</option>
            <option value="Tuesday">Tuesday</option>
            <option value="Wednesday">Wednesday</option>
            <option value="Thursday">Thursday</option>
            <option value="Friday">Friday</option>
            <option value="Saturday">Saturday</option>
        ;
        labRoomSelection.appendChild(daySelect);

        const checkboxContainer = document.createElement('div');
        checkboxContainer.id = checkbox-container-${index + 1};
        labRoomSelection.appendChild(checkboxContainer);

        initializeCheckboxes(checkbox-container-${index + 1}, hour${index + 1});
    });

    document.getElementById('room-scheduling').style.display = 'block';
});

function initializeCheckboxes(containerId, hourId) {
    const checkboxContainer = document.getElementById(containerId);
    checkboxContainer.innerHTML = '';

    for (let i = 1; i <= 7; i++) {
        const label = document.createElement('label');
        label.textContent = Hour ${i};

        const checkbox = document.createElement('input');
        checkbox.type = 'checkbox';
        checkbox.name = ${containerId}-hour${i};
        checkbox.id = ${containerId}-hour${i};

        const div = document.createElement('div');
        div.appendChild(checkbox);
        div.appendChild(label);
        checkboxContainer.appendChild(div);

        checkbox.addEventListener('change', () => {
            handleCheckboxChange(containerId, hourId);
        });
    }
}

function handleCheckboxChange(containerId, hourId) {
    const selectedHourCount = parseInt(document.querySelector([name="${hourId}"]).value, 10) || 0;
    const checkboxes = document.querySelectorAll(#${containerId} input);
    const checkedBoxes = Array.from(checkboxes).filter(cb => cb.checked);

    if (checkedBoxes.length > selectedHourCount) {
        checkedBoxes[selectedHourCount].checked = false;
        alert(You can only select up to ${selectedHourCount} hours.);
    }

    const indices = checkedBoxes.map(cb => Array.from(checkboxes).indexOf(cb));
    if (indices.some((val, i) => val !== indices[0] + i)) {
        checkedBoxes[checkedBoxes.length - 1].checked = false;
        alert('Please select hours consecutively.');
    }
}  



    </script>
</body>
</html>