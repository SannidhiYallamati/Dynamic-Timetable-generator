<?php
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $year = $_POST['year'];
    $course = $_POST['course'];
    $sections = $_POST['sections'] ?? [];

    echo '<form id="resetForm" action="generate_timetable.php" method="POST">';
    echo '<input type="hidden" name="year" value="' . htmlspecialchars($year) . '">';
    echo '<input type="hidden" name="course" value="' . htmlspecialchars($course) . '">';
    foreach ($sections as $section) {
        echo '<input type="hidden" name="sections[]" value="' . htmlspecialchars($section) . '">';
    }
    echo '</form>';
    echo '<script>document.getElementById("resetForm").submit();</script>';
} else {
    echo "Invalid reset.";
}
?>
