<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: ../index.php");
    exit();
}

require '../lang.php'; 
include('../db_connect.php'); 

$session_user = $_SESSION['user'];
$stmt_user = $conn->prepare("SELECT Staff_ID, Role, Full_name FROM staff WHERE Username = ?");
$stmt_user->bind_param("s", $session_user);
$stmt_user->execute();
$user_data = $stmt_user->get_result()->fetch_assoc();

// Store the staff name for the audit log
$full_name = $user_data['Full_name'];

$errors = [];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $class_name = trim($_POST['class_name']);
    $class_details = trim($_POST['class_details']);
    $level = $_POST['level']; 
    $capacity = intval($_POST['capacity']); 
    $date = $_POST['date'];
    $start_time = $_POST['start_time']; 
    $end_time = $_POST['end_time']; 
    $status = $_POST['status'];
    $selected_coaches = isset($_POST['instructor_ids']) ? $_POST['instructor_ids'] : [];

    if (empty($class_name)) $errors['class_name'] = "Class name is required.";
    if ($capacity <= 0) $errors['capacity'] = "Capacity must be at least 1.";
    if (empty($selected_coaches)) $errors['instructor'] = "Please select at least one coach.";
    if (empty($date)) $errors['date'] = "Date is required.";

    if (empty($errors)) {
        try {
            // Start Transaction to ensure both class and coaches are saved
            $conn->begin_transaction();

            $sql = "INSERT INTO class (class_name, class_details, Level, Capacity, Date, start_time, end_time, Status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssissss", $class_name, $class_details, $level, $capacity, $date, $start_time, $end_time, $status);

            if ($stmt->execute()) {
                $new_class_id = $conn->insert_id; 
                
                $bridge_sql = "INSERT INTO class_coaches (Class_ID, Staff_ID) VALUES (?, ?)";
                $bridge_stmt = $conn->prepare($bridge_sql);
                foreach ($selected_coaches as $coach_id) {
                    $bridge_stmt->bind_param("ii", $new_class_id, $coach_id);
                    $bridge_stmt->execute();
                }

                // --- AUDIT LOG START ---
                $log_action = "Created new class: " . $class_name . " (ID: #" . $new_class_id . ") scheduled for " . $date;
                $log_stmt = $conn->prepare("INSERT INTO audit_logs (Staff_ID, Action) VALUES (?, ?)");
                $log_stmt->bind_param("ss", $full_name, $log_action);
                $log_stmt->execute();
                // --- AUDIT LOG END ---

                $conn->commit(); // Save everything
                header("Location: schedule.php?msg=success");
                exit();
            }
        } catch (Exception $e) {
            $conn->rollback(); // Cancel if anything fails
            $errors['db'] = "Database error: " . $e->getMessage();
        }
    }
}

$coaches_res = $conn->query("SELECT Staff_ID, Full_name FROM staff WHERE Role = 'Coach' ORDER BY Full_name ASC");
?>

<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <title><?php echo $text['add_class'];  ?></title>
    <link rel="stylesheet" href="../main.css">
    <link rel="stylesheet" href="staff.css">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet" />
    <style>
        /* Add lines below categories */
        .details-table tr {
            border-bottom: 1px solid #ddd;
        }
        .details-table th, .details-table td {
            padding: 15px;
            vertical-align: middle;
        }

        /* Fix Coach Row Alignment */
        .coach-grid {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .coach-item {
            display: flex;
            align-items: center;
            justify-content: space-between; /* Pushes checkbox to the right */
            width: 100%;
            max-width: 300px; /* Adjust based on your preference */
            cursor: pointer;
        }
        .coach-item input {
            width: 18px !important; /* Overrides global width: 100% */
            height: 18px;
            cursor: pointer;
        }

        .error-msg { color: #dc3545; font-size: 0.85em; font-weight: bold; display: block; margin-top: 5px; }
        .input-error { border: 2px solid #dc3545 !important; }
        
        .details-table input[type="text"], 
        .details-table input[type="number"], 
        .details-table input[type="date"], 
        .details-table select, 
        .details-table textarea {
            width: 100%;
            box-sizing: border-box;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
        }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="header">
    <div class="header-left">
        <button class="open-btn" onclick="w3_open()">☰</button>
        <a href="main.php" class="home-link">
        <span class="material-symbols-outlined"><?php echo $text['home'];  ?></span>
    </a>
        <h1><?php echo $text['add_class'] ?? 'Add New Class'; ?></h1>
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

<div class="details-container">
    <div class="card"> 
        <a href="schedule.php" class="back-button" style="text-decoration: none; font-size: 24px; color: #333;">&#8592;</a>
        <h2 style="text-align: center;"><?php echo $text['new_entry'];  ?></h2>
        
        <form action="add_class.php" method="POST">
            <table class="details-table" style="width: 100%; border-collapse: collapse;">
                <tr>
                    <th><?php echo $text['cname'];  ?></th>
                    <td>
                        <input type="text" name="class_name" placeholder="e.g. Wushu Training" class="<?php echo isset($errors['class_name']) ? 'input-error' : ''; ?>" value="<?php echo htmlspecialchars($_POST['class_name'] ?? ''); ?>">
                        <?php if(isset($errors['class_name'])) echo "<span class='error-msg'>{$errors['class_name']}</span>"; ?>
                    </td>
                </tr>
                
                <tr>
                    <th><?php echo $text['level'];  ?></th>
                    <td>
                        <select name="level">
                            <option value="Beginner" <?php echo (($_POST['level'] ?? '') == 'Beginner') ? 'selected' : ''; ?>><?php echo $text['beginner'];  ?></option>
                            <option value="Advanced" <?php echo (($_POST['level'] ?? '') == 'Advanced') ? 'selected' : ''; ?>><?php echo $text['advanced'];  ?></option>
                        </select>
                    </td>
                </tr>

                <tr>
                    <th><?php echo $text['limit'];  ?></th>
                    <td>
                        <input type="number" name="capacity" class="<?php echo isset($errors['capacity']) ? 'input-error' : ''; ?>" value="<?php echo htmlspecialchars($_POST['capacity'] ?? '20'); ?>">
                        <?php if(isset($errors['capacity'])) echo "<span class='error-msg'>{$errors['capacity']}</span>"; ?>
                    </td>
                </tr>

                <tr>
                    <th><?php echo $text['instructor'];  ?></th>
                    <td>
                        <div class="coach-grid">
                            <?php while($coach = $coaches_res->fetch_assoc()): ?>
                                <label class="coach-item">
                                    <span><?php echo htmlspecialchars($coach['Full_name']); ?></span>
                                    <input type="checkbox" name="instructor_ids[]" value="<?php echo $coach['Staff_ID']; ?>" <?php echo (in_array($coach['Staff_ID'], $_POST['instructor_ids'] ?? [])) ? 'checked' : ''; ?>>
                                </label>
                            <?php endwhile; ?>
                        </div>
                        <?php if(isset($errors['instructor'])) echo "<span class='error-msg'>{$errors['instructor']}</span>"; ?>
                    </td>
                </tr>
                
                <tr>
                    <th><?php echo $text['time'];  ?></th>
                    <td>
                        <div style="display: flex; gap: 10px; align-items: center;">
                            <input type="time" name="start_time" value="<?php echo $_POST['start_time'] ?? '20:00'; ?>" style="width: auto;">
                            <span><?php echo $text['to'];  ?></span>
                            <input type="time" name="end_time" value="<?php echo $_POST['end_time'] ?? '22:00'; ?>" style="width: auto;">
                        </div>
                    </td>
                </tr>

                <tr>
                    <th><?php echo $text['date'];  ?></th>
                    <td>
                        <input type="date" name="date" value="<?php echo $_POST['date'] ?? date('Y-m-d'); ?>">
                    </td>
                </tr>

                <tr>
                    <th><?php echo $text['status'];  ?></th>
                    <td>
                        <select name="status">
                            <option value="Ongoing"><?php echo $text['ongoing'];  ?></option>
                            <option value="Completed"><?php echo $text['completed'];  ?></option>
                            <option value="Canceled"><?php echo $text['cancelled'];  ?></option>
                        </select>
                    </td>
                </tr>

                <tr>
                    <th><?php echo $text['description'];  ?></th>
                    <td><textarea name="class_details" rows="3"><?php echo htmlspecialchars($_POST['class_details'] ?? ''); ?></textarea></td>
                </tr>
            </table>

            <div class="action-bar" style="margin-top: 20px; display: flex; justify-content: flex-end; gap: 10px;">
                <a href="schedule.php" class="btn btn-back" style="background-color: #6c757d; color: white; padding: 10px 25px; text-decoration: none; border-radius: 4px; font-weight: bold;"><?php echo $text['back'];  ?></a>
                <button type="submit" class="btn add-btn" style="background-color: #28a745; color: white; padding: 10px 25px; border: none; border-radius: 4px; font-weight: bold; cursor: pointer;"><?php echo $text['add_class'];  ?></button>
            </div>
        </form>
    </div>
</div>

<script>
    function changeLang(lang) { 
        const urlParams = new URLSearchParams(window.location.search);
        urlParams.set('lang', lang);
        window.location.search = urlParams.toString();
    }
function w3_open() { document.getElementById("mySidebar").classList.add("active"); }
function w3_close() { document.getElementById("mySidebar").classList.remove("active"); }
</script>

</body>
</html>