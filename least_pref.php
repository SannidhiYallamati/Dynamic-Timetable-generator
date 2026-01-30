<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Least Preference Subjects</title>
  <style>
    body { font-family: Arial, sans-serif; background: #f4f4f9; margin: 0; padding: 20px; }
    .container { max-width: 800px; margin: auto; background: #fff; padding: 20px; border-radius: 8px;
                 box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
    h2 { text-align: center; }
    .preference-block { border: 1px solid #ccc; padding: 15px; margin-bottom: 15px; border-radius: 6px; background: #fafafa; }
    label { font-weight: bold; display: block; margin-top: 10px; }
    select { width: 100%; padding: 8px; margin-top: 5px; }
    .subjects { margin-top: 10px; }
    .subject-item { background: #eef; padding: 6px; margin: 4px 0; border-radius: 4px; }
    .add-btn { margin-top: 20px; padding: 10px; width: 100%; background: #4caf50; border: none; color: white; border-radius: 5px; font-size: 16px; cursor: pointer; }
    .add-btn:hover { background: #388e3c; }
    .submit-btn { margin-top: 20px; padding: 12px; width: 100%; background: #5c6bc0; border: none; color: white; border-radius: 5px; font-size: 16px; cursor: pointer; }
    .submit-btn:hover { background: #3f51b5; }
  </style>
</head>
<body>
  <div class="container">
    <h2>Select Least Preference Subjects</h2>
    <form action="save_preferences.php" method="POST" id="preferencesForm">
      <div id="preferences-container"></div>
      <button type="button" class="add-btn" onclick="addPreferenceBlock()">+ Add Preference</button>
      <button type="submit" class="submit-btn">Save Preferences</button>
    </form>
  </div>

  <script>
    let preferenceCount = 0;

    function addPreferenceBlock() {
      const container = document.getElementById("preferences-container");

      const block = document.createElement("div");
      block.classList.add("preference-block");
      block.setAttribute("data-index", preferenceCount);

      block.innerHTML = `
        <label>Select Year:</label>
        <select name="year[]" required onchange="fetchSubjects(${preferenceCount})">
          <option value="" disabled selected>Select Year</option>
          <option value="1st Year">I</option>
          <option value="2nd Year">II</option>
          <option value="3rd Year">III</option>
          <option value="4th Year">IV</option>
        </select>

        <label>Select Course:</label>
        <select name="course[]" required onchange="fetchSubjects(${preferenceCount})">
          <option value="" disabled selected>Select Course</option>
          <option value="BTech">B.Tech</option>
          <option value="MTech">M.Tech</option>
          <option value="BSc">B.Sc</option>
          <option value="MSc">M.Sc</option>
          <option value="MCA">MCA</option>
        </select>

        <label>Select Branch:</label>
        <select name="branch[]" required onchange="fetchSubjects(${preferenceCount})">
          <option value="" disabled selected>Select Branch</option>
          <option value="CSE">CSE</option>
          <option value="ECE">ECE</option>
          <option value="ME">ME</option>
          <option value="EE">EE</option>
          <option value="AI">Artificial Intelligence</option>
          <option value="DS">Data Science</option>
          <option value="ML">Machine Learning</option>
          <option value="CyberSecurity">Cyber Security</option>
          <option value="CloudComputing">Cloud Computing</option>
          <option value="AIML">AI & ML</option>
          <option value="AIDS">AI & DS</option>
        </select>

        <div class="subjects" id="subjects-${preferenceCount}">
          <em>Select year, course, and branch to load subjects...</em>
        </div>
      `;

      container.appendChild(block);
      preferenceCount++;
    }

    function fetchSubjects(index) {
      const block = document.querySelector(`.preference-block[data-index="${index}"]`);
      const year = block.querySelector('select[name="year[]"]').value;
      const course = block.querySelector('select[name="course[]"]').value;
      const branch = block.querySelector('select[name="branch[]"]').value;

      if (year && course && branch) {
        fetch(`fetch_subjects.php?year=${year}&course=${course}&branch=${branch}`)
          .then(res => res.json())
          .then(data => {
            let html = "";
            if (data.length > 0) {
              data.forEach(sub => {
                html += `
                  <div class="subject-item">
                    <label><input type="radio" name="subject[${index}]" value="${sub}" required> ${sub}</label>
                  </div>`;
              });
            } else {
              html = "<em>No subjects found for this selection.</em>";
            }
            document.getElementById(`subjects-${index}`).innerHTML = html;
          });
      }
    }

    // Add first preference by default
    window.onload = addPreferenceBlock;
  </script>
</body>
</html>
