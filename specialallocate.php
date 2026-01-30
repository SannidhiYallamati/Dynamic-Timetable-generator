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
        // Function to fetch hours based on the selected Year, Course, and Branch
        function fetchHours() {
            var year = document.getElementById("year").value;
            var course = document.getElementById("course").value;
            var branch = document.getElementById("branch").value;

            if (year && course && branch) {
                // Create an AJAX request to fetch hours
                var xhr = new XMLHttpRequest();
                xhr.open("POST", "", true); // Post to the same page
                xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
                xhr.onreadystatechange = function() {
                    if (xhr.readyState == 4 && xhr.status == 200) {
                        console.log("Response from server:", xhr.responseText); // Debugging
                        var hours = JSON.parse(xhr.responseText);
                        var hourSelect = document.getElementById("hour");

                        // Clear previous hours
                        hourSelect.innerHTML = "<option value='' disabled selected>Select Hour</option>";

                        if (hours.length > 0) {
                            // Populate the hour dropdown with fetched hours
                            hours.forEach(function(hour) {
                                var option = document.createElement("option");
                                option.value = hour;
                                option.textContent = hour;
                                hourSelect.appendChild(option);
                            });
                        } else {
                            var option = document.createElement("option");
                            option.value = '';
                            option.textContent = 'No hours found';
                            hourSelect.appendChild(option);
                        }
                    }
                };
                xhr.send("year=" + year + "&course=" + course + "&branch=" + branch);
            }
        }

        // Function to fetch sections and display checkboxes based on the selected Year, Course, Branch, and Hour
        function fetchSections() {
            var year = document.getElementById("year").value;
            var course = document.getElementById("course").value;
            var branch = document.getElementById("branch").value;
            var hour = document.getElementById("hour").value;

            if (hour && year && course && branch) {
                // Create an AJAX request to fetch sections
                var xhr = new XMLHttpRequest();
                xhr.open("POST", "", true); // Post to the same page
                xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
                xhr.onreadystatechange = function() {
                    if (xhr.readyState == 4 && xhr.status == 200) {
                        console.log("Response from server:", xhr.responseText); // Debugging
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
                    }
                };
                xhr.send("year=" + year + "&course=" + course + "&branch=" + branch + "&hour=" + hour);
            }
        }
    </script>
</head>
<body>
    <div class="container">
        <h2>Allocate Hour to Employee</h2>
        <form method="POST">
            <label for="employeeName">Employee Name:</label>
            <select id="employeeName" name="employeeName" required>
                <option value="" disabled selected>Select Employee</option>
                <?php foreach ($employeeNames as $employee) { ?>
                    <option value="<?= $employee ?>"><?= $employee ?></option>
                <?php } ?>
            </select>

            <label for="year">Year:</label>
            <select id="year" name="year" onchange="fetchHours()" required>
                <option value="" disabled selected>Select Year</option>
                <option value="1st Year">1st Year</option>
                <option value="2nd Year">2nd Year</option>
                <option value="3rd Year">3rd Year</option>
                <option value="4th Year">4th Year</option>
            </select>

            <label for="course">Course:</label>
            <select id="course" name="course" onchange="fetchHours()" required>
                <option value="" disabled selected>Select Course</option>
                <option value="BTech">B.Tech</option>
                <option value="MTech">M.Tech</option>
                <option value="BSc">B.Sc</option>
                <option value="MSc">M.Sc</option>
                <option value="MCA">MCA</option>
            </select>

            <label for="branch">Branch:</label>
            <select id="branch" name="branch" onchange="fetchHours()" required>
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

            <label for="hour">Hour:</label>
            <select id="hour" name="hour" onchange="fetchSections()" required>
                <option value="" disabled selected>Select Hour</option>
            </select>

            <div class="section-count" id="sections-count">Number of Sections: 0</div>
            <div class="sections-checkboxes" id="sections-checkboxes"></div>

            <button type="submit">Submit</button>
        </form>
    </div>
</body>
</html>