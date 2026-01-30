<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Faculty Signup</title>
    <style>
    body {
        font-family: Arial, sans-serif;
        background-color: #f4f4f9;
        display: flex;
        justify-content: center;
        align-items: center;
        height: 100vh;
        margin: 0;
    }
    .container {
        background: white;
        padding: 30px;
        border-radius: 10px;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        max-width: 500px;
        width: 100%;
    }
    .form-group {
        margin-bottom: 20px;
    }
    .form-group label {
        font-size: 14px;
        color: #555;
        display: block;
        margin-bottom: 5px;
    }
    .form-group select, .form-group input {
        width: 100%;
        padding: 10px;
        border: 1px solid #cccccc;
        border-radius: 5px;
        font-size: 14px;
    }
    .form-group input:invalid, .form-group select:invalid {
        border-color: black; /* Updated to black */
    }
    .form-group input:invalid + .error-message {
        color: black; /* Updated to black */
        font-size: 12px;
        display: block;
    }
    .form-group input[readonly] {
        background-color: #f4f4f4;
    }
    .submit-btn {
        width: 100%;
        padding: 10px;
        background-color: #007bff;
        border: none;
        color: white;
        font-size: 16px;
        border-radius: 5px;
        cursor: pointer;
    }
    .submit-btn:hover {
        background-color: #0056b3;
    }
    .error-message {
        color: black; /* Updated to black */
        font-size: 12px;
        display: none;
    }
</style>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Pre-fill Faculty Name
            document.getElementById('employeeId').addEventListener('change', function () {
                const employeeId = this.value;

                fetch(`get_employee_name.php?employeeId=${employeeId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            document.getElementById('fname').value = data.employee_name;
                        } else {
                            document.getElementById('fname').value = '';
                        }
                    })
                    .catch(error => console.error('Error:', error));
            });

            // Email Validation
            const emailField = document.getElementById('email');
            const emailError = document.getElementById('email-error');

            emailField.addEventListener('input', function () {
                const emailPattern = /^[a-zA-Z0-9]+@gmail\.com$/;
                if (emailField.value && !emailPattern.test(emailField.value)) {
                    emailError.style.display = 'block';
                } else {
                    emailError.style.display = 'none';
                }
            });

            // Phone Number Validation
            const phoneField = document.getElementById('phone');
            const phoneError = document.getElementById('phone-error');

            phoneField.addEventListener('input', function (e) {
                const input = phoneField.value;
                phoneField.value = input.replace(/[^0-9]/g, ''); // Allow only numbers

                if (phoneField.value.length !== 10) {
                    phoneError.style.display = 'block';
                } else {
                    phoneError.style.display = 'none';
                }
            });

            // Password Validation
            const passwordField = document.getElementById('password');
            const confirmPasswordField = document.getElementById('confirm-password');
            const passwordError = document.getElementById('password-error');
            const confirmPasswordError = document.getElementById('confirm-password-error');

            function validatePassword() {
                const password = passwordField.value;
                const confirmPassword = confirmPasswordField.value;

                if (password.length < 8 || password.length > 12) {
                    passwordError.style.display = 'block';
                } else {
                    passwordError.style.display = 'none';
                }

                if (confirmPassword && password !== confirmPassword) {
                    confirmPasswordError.style.display = 'block';
                } else {
                    confirmPasswordError.style.display = 'none';
                }
            }

            passwordField.addEventListener('input', validatePassword);
            confirmPasswordField.addEventListener('input', validatePassword);
        });
    </script>
</head>
<body>
    <div class="container">
        <h2>Faculty Signup</h2>
        <form action="faculty_signup_submit.php" method="POST">
            <div class="form-group">
                <label for="employeeId">Employee ID:</label>
                <select id="employeeId" name="employeeId" required>
                    <option value="" disabled selected>Select Employee ID</option>
                    <?php
                    $conn = new mysqli("localhost", "root", "", "myproject");
                    if ($conn->connect_error) {
                        die("Connection failed: " . $conn->connect_error);
                    }
                    $sql = "SELECT employee_id FROM employees";
                    $result = $conn->query($sql);
                    while ($row = $result->fetch_assoc()) {
                        echo "<option value='{$row['employee_id']}'>{$row['employee_id']}</option>";
                    }
                    $conn->close();
                    ?>
                </select>
            </div>
            <div class="form-group">
                <label for="fname">Faculty Name:</label>
                <input type="text" id="fname" name="fname" readonly>
            </div>
            <div class="form-group">
                <label for="designation">Designation:</label>
                <select id="designation" name="designation" required>
                    <option value="" disabled selected>Select Designation</option>
                    <option value="Professor">Professor</option>
                    <option value="Assistant Professor">Assistant Professor</option>
                    <option value="Associate Professor">Associate Professor</option>
                    <option value="Others">Others</option>
                </select>
            </div>
            <div class="form-group">
                <label for="gender">Gender:</label>
                <select id="gender" name="gender" required>
                    <option value="" disabled selected>Select Gender</option>
                    <option value="Male">Male</option>
                    <option value="Female">Female</option>
                    <option value="Others">Others</option>
                </select>
            </div>
            <div class="form-group">
                <label for="email">Email:</label>
                <input type="email" id="email" name="email" required>
                <span id="email-error" class="error-message">Email must end with @gmail.com and not include special characters.</span>
            </div>
            <div class="form-group">
                <label for="phone">Phone Number:</label>
                <input type="text" id="phone" name="phone" maxlength="10" required>
                <span id="phone-error" class="error-message">Phone number must be exactly 10 digits.</span>
            </div>
            <div class="form-group">
                <label for="password">Password:</label>
                <input type="password" id="password" name="password" required>
                <span id="password-error" class="error-message">Password must be 8-12 characters long.</span>
            </div>
            <div class="form-group">
                <label for="confirm-password">Confirm Password:</label>
                <input type="password" id="confirm-password" name="confirm-password" required>
                <span id="confirm-password-error" class="error-message">Passwords do not match.</span>
            </div>
            <button type="submit" class="submit-btn">Signup</button>
        </form>
    </div>
</body>
</html>