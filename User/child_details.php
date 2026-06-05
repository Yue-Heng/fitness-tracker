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
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $text['mycdetail']; ?></title>
    <link rel="stylesheet" href="../main.css">
    <link rel="stylesheet" href="user.css"> 
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet" />
    <style>
    @media (max-width: 768px) {
        .child-main-wrapper {
            padding: 12px;
            overflow-x: hidden;
        }

        /* Hide table header */
        .child-main-wrapper .data-table thead { display: none !important; }

        /* Force block layout */
        .child-main-wrapper .data-table,
        .child-main-wrapper .data-table tbody,
        .child-main-wrapper .data-table tr { 
            display: block !important; 
            width: 100% !important; 
        }

        /* Each row = card */
        .child-main-wrapper .data-table tr {
            background: white;
            border-radius: 12px;
            border: 1px solid #e8ede9;
            padding: 16px;
            margin-bottom: 12px;
            box-sizing: border-box;
            overflow: hidden;
        }

        /* Each cell = label + value row */
        .child-main-wrapper .data-table td {
            display: flex !important;
            justify-content: space-between;
            align-items: center;
            padding: 6px 0;
            border: none !important;
            border-bottom: 1px solid #f5f5f5 !important;
            font-size: 0.88rem;
            box-sizing: border-box;
            max-width: 100%;
            overflow: hidden;
        }
        .child-main-wrapper .data-table td:last-child {
            border-bottom: none !important;
            padding-top: 12px;
        }

        /* Auto label from data-label attribute */
        .child-main-wrapper .data-table td::before {
            content: attr(data-label);
            font-weight: 600;
            color: #888;
            font-size: 0.78rem;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            flex-shrink: 0;
            margin-right: 10px;
        }

        /* Prevent badges and text overflowing */
        .child-main-wrapper .data-table td span,
        .child-main-wrapper .data-table td .level-badge {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 55%;
        }

        /* Name row — bold header, no label */
        .child-main-wrapper .data-table td.name-cell {
            font-size: 1rem;
            font-weight: 600;
            color: #1e293b;
            border-bottom: 2px solid #eee !important;
            padding-bottom: 10px;
        }
        .child-main-wrapper .data-table td.name-cell::before { display: none; }

        /* Edit button — full width, no label */
        .child-main-wrapper .data-table td.action-cell {
            display: block !important;
            padding-top: 12px;
        }
        .child-main-wrapper .data-table td.action-cell::before { display: none; }
        .edit-btn { width: 100%; text-align: center; box-sizing: border-box; }

        /* Modal full screen */
        .modal-content {
            width: 95%;
            max-height: 90vh;
            overflow-y: auto;
            margin: 5% auto;
        }
        .form-grid { grid-template-columns: 1fr !important; }
        .modal {
        padding: 0;
    }

    .modal-content {
        width: 100%;
        max-width: 100%;
        max-height: 95vh;
        overflow-y: auto;
        margin: 0;
        border-radius: 16px 16px 0 0;
        position: fixed;
        bottom: 0;
        left: 0;
        box-sizing: border-box;
    }

    /* Single column form */
    .form-grid {
        grid-template-columns: 1fr !important;
        gap: 12px;
    }

    /* All form groups take full width */
    .form-group {
        grid-column: span 1 !important;
        width: 100%;
        box-sizing: border-box;
    }

    /* Inputs don't overflow */
    .form-group input,
    .form-group select {
        width: 100%;
        box-sizing: border-box;
    }

    /* Save button full width */
    .save-btn {
        width: 100%;
        box-sizing: border-box;
    }
    }
</style>
</head>
<body>

<?php include 'sidebar.php'; ?>

  <div class="header">
        <div class="header-left">
            <button class="open-btn" onclick="w3_open()">☰</button>
            <a href="main.php" class="home-link">
                <span class="material-symbols-outlined">home</span>
            </a>
            <h1><?php echo $text['mycdetail']; ?></h1>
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
                <td class="name-cell"><?php echo htmlspecialchars($row['Name']); ?></td>
                <td data-label="<?php echo $text['age']; ?>"><?php echo htmlspecialchars($row['Age']); ?></td>
                <td data-label="<?php echo $text['gender']; ?>">
                    <?php 
                    if (strtolower($row['Gender']) == 'male') {
                        echo htmlspecialchars($text['male'] ?? 'Male');
                    } elseif (strtolower($row['Gender']) == 'female') {
                        echo htmlspecialchars($text['female'] ?? 'Female');
                    } else {
                        echo htmlspecialchars($row['Gender']); 
                    }
                    ?>
                </td>
                <td data-label="<?php echo $text['level']; ?>">
                    <?php 
                    $studentLevel = isset($row['Level']) ? strtolower($row['Level']) : 'beginner';
                    $levelClass = ($studentLevel == 'advanced') ? 'level-advanced' : 'level-beginner';
                    $badgeText = ($studentLevel == 'advanced') ? $text['advanced'] : $text['beginner'];
                    ?>
                    <span class="level-badge <?php echo $levelClass; ?>">
                        <?php echo htmlspecialchars($badgeText); ?>
                    </span>
                </td>
              <td data-label="<?php echo $text['status']; ?>" class="<?php echo (strtolower($row['Monthly_Status']) == 'unpaid') ? 'status-unpaid' : 'status-paid'; ?>">
                    <span style="display: flex; align-items: center; gap: 5px;">
                        <span class="status-dot"></span>
                        <?php 
                        if (strtolower($row['Monthly_Status']) == 'unpaid') {
                            echo htmlspecialchars($text['unpaid'] ?? 'Unpaid');
                        } else {
                            echo htmlspecialchars($text['paid'] ?? 'Paid');
                        }
                        ?>
                    </span>
                </td>
                <td class="action-cell">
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
                    <label><?php echo $text['Relationship'] ?? 'Relationship'; ?></label>
                    <select name="relationship" id="modal_relationship">
                        <option value="Father"><?php echo $text['father'] ; ?></option>
                        <option value="Mother"><?php echo $text['mother']; ?></option>
                        <option value="Guardian"><?php echo $text['guardian']; ?></option>
                    </select>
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
    const url = new URL(window.location.href); url.searchParams.set('lang', lang); window.location.href = url.toString();
}

function openEditModal(data) {
    document.getElementById('modal_stud_id').value = data.Stud_ID || '';
    document.getElementById('modal_name').value = data.Name || '';
    document.getElementById('modal_age').value = data.Age || '';
    document.getElementById('modal_gender').value = data.Gender || 'Male';
    document.getElementById('modal_dob').value = data.DOB || '';
    document.getElementById('modal_school').value = data.School || '';
    document.getElementById('modal_emergency_name').value = data.Emergency_Name || '';
    document.getElementById('modal_emergency_phone').value = data.Emergency_Phone || '';
    document.getElementById('modal_relationship').value = data.Relationship || 'Father';    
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