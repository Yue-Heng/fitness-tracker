<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: ../index.php");
    exit();
}

require '../lang.php';
include('../db_connect.php');

// 1. Get Parent ID from URL
if (!isset($_GET['id'])) {
    header("Location: parentlist.php");
    exit();
}

$parent_id = $_GET['id'];

// 2. Fetch specific parent details
$stmt_parent = $conn->prepare("SELECT * FROM parent WHERE Parent_ID = ?");
$stmt_parent->bind_param("s", $parent_id);
$stmt_parent->execute();
$parent = $stmt_parent->get_result()->fetch_assoc();

if (!$parent) {
    die("Error: Parent record not found.");
}

// 3. Fetch all students linked to this parent
$stmt_children = $conn->prepare("SELECT Stud_ID, Name, Level FROM student WHERE Parent_ID = ?");
$stmt_children->bind_param("s", $parent_id); 
$stmt_children->execute();
$children_result = $stmt_children->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo $text['parent_details'] ?? 'Parent Profile'; ?> - <?php echo htmlspecialchars($parent['Full_Name']); ?></title>
    <link rel="stylesheet" href="../main.css">
    <link rel="stylesheet" href="staff.css">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet" />
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <div class="header">
        <div class="header-left">
            <button class="open-btn" onclick="w3_open()">☰</button>
            <a href="main.php" class="home-link">
        <span class="material-symbols-outlined">home</span>
    </a>
            <h1><?php echo $text['pprofile'] ; ?></h1>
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
        
            <a href="parentlist.php" class="back-button" title="Back">&#8592;</a>
            
            
            <table class="details-table">
                <tr>
                    <th><?php echo $text['fullname'] ?></th>
                    <td><?php echo htmlspecialchars($parent['Full_Name']); ?></td>
                </tr>
                <tr>
                    <th><?php echo $text['gender']; ?></th>
                    <td>
                        <?php 
                            $gender = strtolower($parent['Gender'] ?? ''); 
                            
                            echo htmlspecialchars($gender == 'male' ? $text['male'] : $text['female']); 
                        ?>
                    </td>
                </tr>
                <tr>
                    <th><?php echo $text['role']; ?></th>
                    <td>
                        <?php 
                            $role = strtolower($parent['Role'] ?? ''); 
                            
                            echo htmlspecialchars($role == 'parent' ? $text['parent'] : $text['guardian']); 
                        ?>
                    </td>
                </tr>
                <tr>
                    <th><?php echo $text['email']; ?></th>
                    <td><?php echo htmlspecialchars($parent['Email']); ?></td>
                </tr>
                <tr>
                    <th><?php echo $text['phone']; ?></th>
                    <td style="font-weight: bold;"><?php echo htmlspecialchars($parent['Phone_Number']); ?></td>
                </tr>
                
                <tr style="border-top: 2px solid #000 !important; border-bottom: none !important;">
                <th colspan="2" style="padding-top: 20px; color: #000; border-bottom: none !important;">
                    <?php echo $text['linked']; ?>
                </th>
                <tr style="border-top: 2px solid #000 !important;">
                <td colspan="2" style="padding: 0; border: none !important;"></td>
            </tr>
            </tr>

            <tr>
                <td colspan="2" style="padding: 0; border: none !important;">
                    <table style="width: 100%; border-collapse: collapse; border: none !important; margin: 0;">
                        <thead style="background: #f8f9fa; border-bottom: 2px solid #eee;">
                            <tr>
                                <th style="padding: 10px; font-size: 0.85em; text-align: left; border: none !important;"><?php echo $text['studentid']; ?></th>
                                <th style="padding: 10px; font-size: 0.85em; text-align: left; border: none !important;"><?php echo $text['sname']; ?></th>
                                <th style="padding: 10px; font-size: 0.85em; text-align: left; border: none !important;"><?php echo $text['level']; ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($children_result->num_rows > 0): ?>
                                <?php while($child = $children_result->fetch_assoc()): ?>
                                    <tr style="border-bottom: 1px solid #eee; cursor: pointer;" 
                                        onclick="window.location='student_details.php?id=<?php echo $child['Stud_ID']; ?>'">
                                        <td style="padding: 10px; border: none !important;">#<?php echo htmlspecialchars($child['Stud_ID']); ?></td>
                                        <td style="padding: 10px; border: none !important; color: #007bff; font-weight: bold;">
                                            <?php echo htmlspecialchars($child['Name']); ?>
                                        </td>
                                        <td style="padding: 10px; border: none !important;">
                                            <span class="status-pill <?php echo (strtolower($child['Level']) == 'advanced') ? 'level-advanced' : 'level-beginner'; ?>">
                                                <?php 
                                                    // Check the actual Level value instead of just checking if $child exists
                                                    echo htmlspecialchars(strtolower($child['Level']) == 'advanced' ? $text['advanced'] : $text['beginner']); 
                                                ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" style="padding: 20px; text-align: center; color: #999; border: none !important;"><?php echo $text['nolinked']; ?>.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </td>
            </tr>


</table>

    </div>

    <script>
    function changeLang(lang) { 
        // Use the $parent_id variable defined at the top of the PHP script
        window.location.href = 'parent_details.php?id=<?php echo urlencode($parent_id); ?>&lang=' + lang; 
    }

    function w3_open() { 
        document.getElementById("mySidebar").classList.add("active"); 
    }
    function w3_close() { 
        document.getElementById("mySidebar").classList.remove("active"); 
    }
</script>
</body>
</html>