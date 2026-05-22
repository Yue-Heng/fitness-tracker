<?php
session_start();
include '../db_connect.php';
require '../lang.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$parent_id = $_SESSION['user_id'];
$message = "";

// Handle Update Request
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_child'])) {
    $stud_id = $_POST['stud_id'];
    $name = $_POST['name'];
    $age = $_POST['age'];
    $gender = $_POST['gender'];
    $school = $_POST['school'];
    $dob = $_POST['dob'];
    $emergency_name = $_POST['emergency_name'];
    $emergency_phone = $_POST['emergency_phone'];
    $relationship = $_POST['relationship'];

    // Update query targeting student table
    $update_query = "UPDATE student SET Name=?, Age=?, Gender=?, School=?, DOB=?, Emergency_Name=?, Emergency_Phone=?, Relationship=? 
                     WHERE Stud_ID=? AND Parent_ID=?";
    $stmt = $conn->prepare($update_query);
    $stmt->bind_param("sissssssii", $name, $age, $gender, $school, $dob, $emergency_name, $emergency_phone, $relationship, $stud_id, $parent_id);
    
    if ($stmt->execute()) {
        $message = "<div class='alert success'>Child details updated successfully!</div>";
    } else {
        $message = "<div class='alert error'>Error updating record.</div>";
    }
}

// Fetch children based on Parent_ID
$query = "SELECT * FROM student WHERE Parent_ID = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $parent_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo $text['mycdetail']; ?></title>
    <link rel="stylesheet" href="../main.css">
    <link rel="stylesheet" href="user.css"> </head>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet" />
<body>

<?php include 'sidebar.php'; ?>

  <div class="header">
        <div class="header-left">
            <button class="open-btn" onclick="w3_open()">☰</button>
            <a href="main.php" class="home-link">
        <span class="material-symbols-outlined"><?php echo $text['home']; ?></span>
    </a>
            <h1><?php echo $text['schedule']; ?></h1>
        </div>
        <div class="header-right">
            <div class="dropdown-wrapper">
                <select name="lang" id="lang" onchange="changeLang(this.value)">
                    <option value="en" <?php if($lang=='en') echo 'selected'; ?>>EN</option>
                    <option value="ms" <?php if($lang=='ms') echo 'selected'; ?>>BM</option>
                    <option value="cn" <?php if($lang=='cn') echo 'selected'; ?>>中文</option>
                </select>
            </div>
            <a href="../logout.php"><?php echo $text['logout']; ?></a>
        </div>
    </div>


<div class="child-main-wrapper">
    <?php echo $message; ?>
    <table class="data-table">
        <thead>
            <tr>
                <th><?php echo $text['fullname']; ?></th>
                <th><?php echo $text['age']; ?></th>
                <th><?php echo $text['gender']; ?></th>
                <th><?php echo $text['level']; ?></th>
                <th><?php echo $text['status']; ?></th>
                <th><?php echo $text['action']; ?></th>
            </tr>
        </thead>
        <tbody>
            <?php while($row = $result->fetch_assoc()): ?>
            <tr>
                <td><?php echo $row['Name']; ?></td>
                <td><?php echo $row['Age']; ?></td>
                <td><?php echo $row['Gender']; ?></td>
                <td><span class="level-badge"><?php echo $row['Level']; ?></span></td>
                <td class="<?php echo ($row['Monthly_Status'] == 'Unpaid') ? 'status-unpaid' : 'status-paid'; ?>">
                    ● <?php echo $row['Monthly_Status']; ?>
                </td>
                <td>
                    <button class="edit-btn" onclick='openEditModal(<?php echo json_encode($row); ?>)'><?php echo $text['edit_info']; ?></button>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<div id="editModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal()">&times;</span>
        <h3><?php echo $text['editchild']; ?></h3>
        <form method="POST">
            <input type="hidden" name="stud_id" id="modal_stud_id">
            <div class="form-grid">
                <div class="form-group">
                    <label><?php echo $text['fullname']; ?></label>
                    <input type="text" name="name" id="modal_name" required>
                </div>
                <div class="form-group">
                    <label><?php echo $text['age']; ?></label>
                    <input type="number" name="age" id="modal_age" required>
                </div>
                <div class="form-group">
                    <label><?php echo $text['gender']; ?></label>
                    <select name="gender" id="modal_gender">
                        <option value="Male"><?php echo $text['male']; ?></option>
                        <option value="Female"><?php echo $text['female']; ?></option>
                    </select>
                </div>
                <div class="form-group">
                    <label><?php echo $text['dob']; ?></label>
                    <input type="date" name="dob" id="modal_dob" required>
                </div>
                <div class="form-group" style="grid-column: span 2;">
                    <label><?php echo $text['school']; ?></label>
                    <input type="text" name="school" id="modal_school" required>
                </div>
                <div class="form-group">
                    <label><?php echo $text['emername']; ?></label>
                    <input type="text" name="emergency_name" id="modal_emergency_name">
                </div>
                <div class="form-group">
                    <label><?php echo $text['emercont']; ?></label>
                    <input type="text" name="emergency_phone" id="modal_emergency_phone">
                </div>
                <div class="form-group">
                    <label><?php echo $text['relationship']; ?></label>
                    <input type="text" name="relationship" id="modal_relationship">
                </div>
                <button type="submit" name="update_child" class="save-btn"><?php echo $text['save']; ?></button>
            </div>
        </form>
    </div>
</div>

<script>
     function changeLang(lang) { 
        const urlParams = new URLSearchParams(window.location.search);
        urlParams.set('lang', lang);
        window.location.href = 'child_details.php?' + urlParams.toString();
    }

function openEditModal(data) {
    document.getElementById('modal_stud_id').value = data.Stud_ID;
    document.getElementById('modal_name').value = data.Name;
    document.getElementById('modal_age').value = data.Age;
    document.getElementById('modal_gender').value = data.Gender;
    document.getElementById('modal_dob').value = data.DOB;
    document.getElementById('modal_school').value = data.School;
    document.getElementById('modal_emergency_name').value = data.Emergency_Name;
    document.getElementById('modal_emergency_phone').value = data.Emergency_Phone;
    document.getElementById('modal_relationship').value = data.Relationship;
    document.getElementById('editModal').style.display = "block";
}

function closeModal() {
    document.getElementById('editModal').style.display = "none";
}

window.onclick = function(event) {
    if (event.target == document.getElementById('editModal')) {
        closeModal();
    }
}

function w3_open() { document.getElementById("mySidebar").classList.add("active"); }
function w3_close() { document.getElementById("mySidebar").classList.remove("active"); }
</script>

</body>
</html>