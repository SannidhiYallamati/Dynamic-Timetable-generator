<?php
// config.php - Configuration and constants

// DB Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'myproject');
define('DB_PORT', 3306);

// Timetable Configuration
define('DAYS', ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday']);
define('HOURS_PER_DAY', 7);
define('MORNING_END', 4);
define('EVENING_START', 5);
define('MAX_LAB_BLOCK', 3);
define('MIN_LAB_BLOCK', 2);
define('MAX_DAILY_SUBJECT', 2);
define('MAX_WEEKLY_SUBJECT', 6);
define('MAX_WEEKLY_GAP_FILL', 7);
define('LEAST_PREF_WEEKLY_CAP', 4);
define('SPECIAL_HOURS_ORDER', ['COUN', 'SPORTS', 'LIBRARY']);

// Session types
define('SESSION_MORNING', 'M');
define('SESSION_EVENING', 'E');
?>