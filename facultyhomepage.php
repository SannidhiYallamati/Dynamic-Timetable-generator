<?php
// --- PHP Session and Security Checks ---
session_start(); // Always start the session at the very beginning of the script

// Check if the user is logged in. If not, redirect them to the login page.
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: facultylogin.php"); // Redirect to your login page
    exit(); // Important: Always exit after a header redirect
}

// Retrieve the faculty's first name from the session.
// Use htmlspecialchars() for security to prevent XSS vulnerabilities.
// The '??' operator provides a default value ('Faculty Member') if $_SESSION['fname'] isn't set for some reason.
$fname = htmlspecialchars($_SESSION['fname'] ?? 'Faculty Member');

// --- End PHP Session and Security Checks ---
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome - Faculty Portal</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root {
            --primary-color: #007bff;
            --primary-dark: #0056b3;
            --secondary-color: #6c757d;
            --secondary-dark: #5a6268;
            --background-light: #f0f2f5;
            --text-dark: #343a40;
            --text-medium: #6c757d;
            --card-background: #ffffff;
            --border-color: #e0e0e0;
            --shadow-light: rgba(0, 0, 0, 0.08);
            --shadow-medium: rgba(0, 0, 0, 0.15);
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(to right, var(--background-light), #e9ecef); /* Subtle gradient */
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh; /* Use min-height for full viewport height */
            color: var(--text-dark);
            overflow: hidden; /* Prevent scrollbar if content is slightly larger */
            position: relative; /* For absolute positioning of top buttons */
        }

        .container {
            text-align: center;
            background: var(--card-background);
            padding: 50px; /* Increased padding */
            border-radius: 15px; /* More pronounced border-radius */
            width: 100%;
            max-width: 550px; /* Slightly adjusted max-width */
            box-sizing: border-box;
            border: 1px solid var(--border-color);
            box-shadow: 0 15px 30px var(--shadow-light); /* More refined shadow */
            transition: transform 0.4s ease-in-out, box-shadow 0.4s ease-in-out;
        }

        .container:hover {
            transform: translateY(-8px); /* More pronounced lift on hover */
            box-shadow: 0 20px 40px var(--shadow-medium); /* Deeper shadow on hover */
        }

        h1 {
            color: var(--primary-color);
            font-size: 42px; /* Larger heading */
            margin-bottom: 25px; /* Increased margin */
            font-weight: 700; /* Bolder heading */
            letter-spacing: -0.5px; /* Slight letter spacing adjustment */
        }

        p {
            font-size: 19px; /* Slightly larger paragraph text */
            color: var(--text-medium);
            margin-bottom: 40px; /* Increased margin */
            line-height: 1.7; /* Improved readability */
            font-weight: 300; /* Lighter paragraph weight */
        }

        .links {
            display: flex;
            flex-direction: column;
            gap: 20px; /* Increased gap between buttons */
            margin-bottom: 20px;
            align-items: center;
        }

        .button { /* Renamed to .button for better reusability */
            background-color: var(--primary-color);
            color: white;
            padding: 16px 32px; /* Increased padding */
            border: none; /* No border for a cleaner look */
            border-radius: 10px; /* More rounded corners */
            font-size: 18px; /* Larger font size */
            cursor: pointer;
            transition: background-color 0.3s ease, transform 0.3s ease, box-shadow 0.3s ease;
            width: 100%;
            max-width: 300px; /* Adjusted max-width for main buttons */
            font-weight: 500; /* Medium font weight */
            box-shadow: 0 6px 12px rgba(0, 123, 255, 0.25); /* Subtle initial shadow */
            text-decoration: none; /* Ensure no underline on links wrapping buttons */
            display: inline-flex; /* For icon alignment if added later */
            justify-content: center;
            align-items: center;
        }

        .button:hover {
            background-color: var(--primary-dark);
            transform: translateY(-6px); /* More pronounced lift on hover */
            box-shadow: 0 10px 20px rgba(0, 123, 255, 0.35); /* Enhanced shadow on hover */
        }

        .button:active {
            transform: translateY(1px);
            box-shadow: 0 3px 6px rgba(0, 0, 0, 0.1);
        }

        .button:focus {
            outline: none;
            box-shadow: 0 0 0 4px rgba(0, 123, 255, 0.4); /* Clearer focus ring */
        }

        /* Top-right corner navigation buttons */
        .top-nav {
            position: absolute;
            top: 30px; /* Adjusted top position */
            right: 30px; /* Adjusted right position */
            display: flex;
            gap: 25px; /* Adjusted gap */
            align-items: flex-start; /* Align to top */
        }

        .nav-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-decoration: none; /* Remove underline from nav items */
        }

        .nav-icon-button {
            background: none;
            border: none;
            font-size: 30px; /* Slightly larger icons */
            cursor: pointer;
            color: var(--primary-color);
            transition: color 0.3s ease, transform 0.3s ease, background-color 0.3s ease;
            padding: 10px; /* Increased padding for click area */
            border-radius: 50%; /* Make them perfectly round */
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .nav-icon-button:hover {
            color: var(--primary-dark);
            transform: scale(1.18); /* More pronounced scale */
            background-color: rgba(0, 123, 255, 0.08); /* Light background on hover */
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        .nav-icon-button:active {
            transform: scale(1.05);
        }

        .nav-icon-button:focus {
            outline: none;
            box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.5);
        }

        .nav-label {
            font-size: 14px;
            color: var(--text-medium);
            margin-top: 8px; /* Adjusted margin */
            font-weight: 400;
        }

        /* Responsive Adjustments */
        @media (max-width: 768px) {
            .container {
                padding: 40px 30px;
                margin: 0 20px;
                max-width: 90%; /* Allow container to take more width */
            }
            h1 {
                font-size: 36px;
            }
            p {
                font-size: 17px;
            }
            .button {
                padding: 14px 28px;
                font-size: 16px;
                max-width: 280px;
            }
            .top-nav {
                flex-direction: row; /* Keep row direction for top nav on tablets */
                top: 20px;
                right: 20px;
                gap: 15px;
            }
            .nav-icon-button {
                font-size: 26px;
                padding: 8px;
            }
            .nav-label {
                font-size: 13px;
            }
        }

        @media (max-width: 480px) {
            .container {
                padding: 30px 20px;
                margin: 0 15px;
            }
            h1 {
                font-size: 30px;
                margin-bottom: 20px;
            }
            p {
                font-size: 15px;
                margin-bottom: 30px;
            }
            .button {
                padding: 12px 24px;
                font-size: 15px;
                max-width: 100%; /* Full width for buttons on very small screens */
            }
            .top-nav {
                flex-direction: column; /* Stack top nav on very small phones */
                top: 15px;
                right: 15px;
                gap: 10px;
            }
            .nav-icon-button {
                font-size: 24px;
            }
            .nav-label {
                font-size: 11px; /* Smaller labels */
            }
        }
    </style>
</head>
<body>
    <div class="top-nav">
        <a href="firstpage.html" class="nav-item" title="Home">
            <button class="nav-icon-button"><i class="fas fa-home"></i></button>
            <span class="nav-label">Home</span>
        </a>
        <a href="logout.php" class="nav-item" title="Logout">
            <button class="nav-icon-button"><i class="fas fa-sign-out-alt"></i></button>
            <span class="nav-label">Logout</span>
        </a>
    </div>

    <div class="container">
        <h1>Welcome, <?php echo $fname; ?>!</h1>
        <p>Your dedicated portal for managing academic activities and personal information.</p>
        
        <div class="links">
            <a href="facultyprofile.php" class="button">View Your Profile</a>
            <a href="faculty_timetable.php" class="button">View Your Timetable</a>
        </div>
    </div>
</body>
</html>