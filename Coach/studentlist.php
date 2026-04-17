<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: ../index.php");
    exit();
}

require '../lang.php';
include('../db_connect.php');

$session_user = $_SESSION['user'];
$stmt = $conn->prepare("SELECT Staff_ID, Role, Full_name FROM staff WHERE Username = ?");
$stmt->bind_param("s", $session_user);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();

$user_role = $user_data['Role'];
$user_id   = $user_data['Staff_ID'];

// Updated query to match your table columns: Stud_ID and Name
$sql = "SELECT Stud_ID, Name, Age, Gender FROM student ORDER BY Name ASC";
$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo $text['viewslist'] ?? 'Student List'; ?></title>
    <link rel="stylesheet" href="../main.css">
    <link rel="stylesheet" href="staff.css">
</head>

<body>
    <?php include 'sidebar.php'; ?>

    <div class="header">
        <div class="header-left">
            <button class="open-btn" onclick="w3_open()">☰</button>
            <h1><?php echo $text['viewslist'] ?? 'Student List'; ?></h1>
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

    <div style="margin: 20px auto; width: 90%;">
        <table>
            <thead>
                <tr>
                    <th><?php echo $text['name'] ?? 'Full Name'; ?></th>
                    <th><?php echo $text['age'] ?? 'Age'; ?></th>
                    <th><?php echo $text['gender'] ?? 'Gender'; ?></th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = mysqli_fetch_assoc($result)): ?>
                <tr>
                    <td>
                        <a href="student_details.php?id=<?php echo $row['Stud_ID']; ?>" class="class-link" style="text-decoration: none; font-weight: bold;">
                            <?php echo htmlspecialchars($row['Name']); ?>
                        </a>
                    </td>
                    <td><?php echo htmlspecialchars($row['Age']); ?></td>
                    <td><?php echo htmlspecialchars($row['Gender']); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <script>
    function changeLang(lang) { window.location.href = 'studentlist.php?lang=' + lang; }
    </script>
</body>
</html>