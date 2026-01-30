<?php
$conn = new mysqli("localhost", "root", "", "myproject", 3306);
if ($conn->connect_error) {
  die("DB Connection failed: " . $conn->connect_error);
}

// Handle Add Room
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
  $name = trim($_POST['lab_room_name'] ?? '');
  if ($name === '') {
    $error = "Lab room name cannot be empty.";
  } else {
    // Check if exists (case-insensitive)
    $stmt = $conn->prepare("SELECT lab_room_id FROM lab_rooms WHERE LOWER(lab_room_name) = LOWER(?)");
    $stmt->bind_param("s", $name);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
      $error = "Lab room already exists.";
    } else {
      $stmt->close();
      $stmt = $conn->prepare("INSERT INTO lab_rooms (lab_room_name) VALUES (?)");
      $stmt->bind_param("s", $name);
      if ($stmt->execute()) {
        $success = "Lab room added successfully.";
      } else {
        $error = "Database insert failed: " . $stmt->error;
      }
    }
    $stmt->close();
  }
}

// Handle Edit Room
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
  $id = intval($_POST['lab_room_id'] ?? 0);
  $name = trim($_POST['lab_room_name'] ?? '');
  if ($id <= 0) {
    $error = "Invalid room ID.";
  } elseif ($name === '') {
    $error = "Lab room name cannot be empty.";
  } else {
    // Check if new name conflicts with another room
    $stmt = $conn->prepare("SELECT lab_room_id FROM lab_rooms WHERE LOWER(lab_room_name) = LOWER(?) AND lab_room_id != ?");
    $stmt->bind_param("si", $name, $id);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
      $error = "Another lab room with this name already exists.";
    } else {
      $stmt->close();
      $stmt = $conn->prepare("UPDATE lab_rooms SET lab_room_name = ? WHERE lab_room_id = ?");
      $stmt->bind_param("si", $name, $id);
      if ($stmt->execute()) {
        $success = "Lab room updated successfully.";
      } else {
        $error = "Database update failed: " . $stmt->error;
      }
    }
    $stmt->close();
  }
}

// Handle Delete Room
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
  $id = intval($_POST['lab_room_id'] ?? 0);
  if ($id <= 0) {
    $error = "Invalid room ID.";
  } else {
    // Delete room
    $stmt = $conn->prepare("DELETE FROM lab_rooms WHERE lab_room_id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
      $success = "Lab room deleted successfully.";
    } else {
      $error = "Database delete failed: " . $stmt->error;
    }
    $stmt->close();
  }
}

// Fetch all lab rooms
$result = $conn->query("SELECT lab_room_id, lab_room_name FROM lab_rooms ORDER BY lab_room_name ASC");
?>

<!DOCTYPE html>
<html>
<head>
  <title>Lab Rooms Management</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      background-color: #f5f7fa;
      margin: 0;
      height: 100vh;
      display: flex;
      justify-content: center;
      align-items: flex-start;
      padding: 40px 0;
    }
    .container {
      background: #fff;
      padding: 30px 40px;
      border-radius: 10px;
      box-shadow: 0 4px 15px rgba(0,0,0,0.1);
      max-width: 600px;
      width: 100%;
      box-sizing: border-box;
    }
    h1, h2 {
      color: #2c3e50;
      margin-top: 0;
      text-align: center;
    }
    form {
      margin-bottom: 20px;
    }
    label {
      display: block;
      margin-bottom: 8px;
      font-weight: bold;
      font-size: 14px;
    }
    input[type="text"] {
      width: 100%;
      padding: 10px 12px;
      margin-bottom: 15px;
      border: 1px solid #bdc3c7;
      border-radius: 5px;
      font-size: 14px;
      box-sizing: border-box;
      transition: border-color 0.3s;
    }
    input[type="text"]:focus {
      border-color: #2980b9;
      outline: none;
    }
    button, .btn {
      padding: 6px 12px;
      background-color: #2980b9;
      border: none;
      border-radius: 5px;
      color: white;
      font-weight: bold;
      font-size: 13px;
      cursor: pointer;
      transition: background-color 0.3s;
      text-decoration: none;
      display: inline-block;
      margin-right: 6px;
    }
    button:hover, .btn:hover {
      background-color: #1f6391;
    }
    table {
      border-collapse: collapse;
      width: 100%;
      margin-top: 10px;
    }
    th, td {
      padding: 10px;
      border-bottom: 1px solid #eee;
      text-align: left;
      vertical-align: middle;
      font-size: 14px;
    }
    th {
      background-color: #ecf0f1;
    }
    .message {
      margin-bottom: 15px;
      padding: 10px 15px;
      border-radius: 6px;
      font-size: 14px;
      text-align: center;
    }
    .error {
      background-color: #fcebea;
      color: #cc1f1a;
      border: 1px solid #f5c6cb;
    }
    .success {
      background-color: #e6ffed;
      color: #2f855a;
      border: 1px solid #a3f7bf;
    }
    .edit-form {
      display: none;
      margin-top: 10px;
    }
    .action-buttons {
      white-space: nowrap;
    }
  </style>
  <script>
    function toggleEditForm(id) {
      var form = document.getElementById('edit-form-' + id);
      if (form.style.display === 'block') {
        form.style.display = 'none';
      } else {
        // Hide all other edit forms first
        document.querySelectorAll('.edit-form').forEach(function(f) {
          f.style.display = 'none';
        });
        form.style.display = 'block';
      }
    }
    function cancelEdit(id) {
      document.getElementById('edit-form-' + id).style.display = 'none';
    }
  </script>
</head>
<body>
  <div class="container">
    <h1>Lab Rooms Management</h1>

    <?php if (!empty($error)): ?>
      <div class="message error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if (!empty($success)): ?>
      <div class="message success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <!-- Add New Lab Room -->
    <form method="post" action="">
      <input type="hidden" name="action" value="add">
      <label for="lab_room_name">New Lab Room Name:</label>
      <input type="text" name="lab_room_name" id="lab_room_name" required>
      <button type="submit">Add Lab Room</button>
    </form>

    <h2>Existing Lab Rooms</h2>
    <?php if ($result->num_rows == 0): ?>
      <p>No lab rooms found.</p>
    <?php else: ?>
      <table>
        <thead>
          <tr>
            <th>Room Name</th>
            <th style="width: 160px;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php while ($row = $result->fetch_assoc()): ?>
            <tr id="room-row-<?= $row['lab_room_id'] ?>">
              <td>
                <span class="room-name"><?= htmlspecialchars($row['lab_room_name']) ?></span>
                <!-- Edit form -->
                <form method="post" action="" class="edit-form" id="edit-form-<?= $row['lab_room_id'] ?>">
                  <input type="hidden" name="action" value="edit">
                  <input type="hidden" name="lab_room_id" value="<?= $row['lab_room_id'] ?>">
                  <input type="text" name="lab_room_name" value="<?= htmlspecialchars($row['lab_room_name']) ?>" required>
                  <button type="submit">Save</button>
                  <button type="button" onclick="cancelEdit(<?= $row['lab_room_id'] ?>)">Cancel</button>
                </form>
              </td>
              <td class="action-buttons">
                <button type="button" class="btn" onclick="toggleEditForm(<?= $row['lab_room_id'] ?>)">Edit</button>

                <form method="post" action="" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this room?');">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="lab_room_id" value="<?= $row['lab_room_id'] ?>">
                  <button type="submit" class="btn" style="background-color: #c0392b;" onmouseover="this.style.backgroundColor='#962d22'" onmouseout="this.style.backgroundColor='#c0392b'">Delete</button>
                </form>
              </td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</body>
</html>

<?php
$conn->close();
?>
