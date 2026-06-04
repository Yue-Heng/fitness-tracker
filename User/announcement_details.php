<?php
session_start();
include '../db_connect.php'; 
require '../lang.php'; 

if (!isset($_SESSION['user'])) {
    header("Location: ../index.php");
    exit();
}

$annonce_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$session_user = $_SESSION['user'];

// Improved Query with proper Aliases and permission checks
$query = "SELECT a.Title, a.Content, a.Date, 
                 c.Class_Name, c.Level, 
                 st.Full_Name AS Staff_Name,
                 (SELECT GROUP_CONCAT(s.Name SEPARATOR ', ') 
                  FROM student s 
                  JOIN class_enrollment ce ON s.Stud_ID = ce.Stud_ID 
                  WHERE ce.Class_ID = a.Class_ID AND s.Parent_ID = p.Parent_ID) AS Student_Name
          FROM announcement a
          INNER JOIN class c ON a.Class_ID = c.Class_ID
          INNER JOIN staff st ON a.Staff_ID = st.Staff_ID
          CROSS JOIN parent p
          WHERE a.Annonce_ID = ? 
          AND p.Username = ?
          AND EXISTS (
              SELECT 1 FROM class_enrollment ce 
              JOIN student s ON ce.Stud_ID = s.Stud_ID 
              WHERE ce.Class_ID = a.Class_ID AND s.Parent_ID = p.Parent_ID
          )";

$stmt = $conn->prepare($query);
$stmt->bind_param("is", $annonce_id, $session_user);
$stmt->execute();
$announcement = $stmt->get_result()->fetch_assoc();

if (!$announcement) {
    // If it still fails, let's debug why
    die("Debug: No announcement found for ID: $annonce_id and User: $session_user. Ensure your children are enrolled in Class ID: " . $annonce_id);
}
?>

<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $text['anndetails']; ?></title>
    <link rel="stylesheet" href="../main.css">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet" />
    <style>
        body { background-color: #f4f7f6; font-family: 'Segoe UI', sans-serif; }
        .details-card { 
            max-width: 850px; margin: 50px auto; background: #fff; 
            padding: 40px; border-radius: 12px; box-shadow: 0 8px 24px rgba(0,0,0,0.1); 
        }
        .back-link { color: #28a745; text-decoration: none; font-size: 0.9rem; display: block; margin-bottom: 20px; }
        
        .ann-title { color: #28a745; font-size: 1.8rem; margin-bottom: 25px; font-weight: bold; }
        
        /* Proper Alignment Grid */
        .info-table { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
        .info-row { border-bottom: 1px solid #f0f0f0; }
        .info-row:last-child { border-bottom: none; }
        .info-label { 
            width: 180px; padding: 15px 0; font-weight: bold; color: #444; 
            vertical-align: top; 
        }
        .info-value { padding: 15px 0; color: #666; }

        .content-container { 
            background: #fbfbfb; padding: 30px; border-radius: 10px; 
            min-height: 200px; margin-top: 10px; border: 1px solid #f0f0f0;
        }
        .content-label { font-weight: bold; margin-bottom: 20px; display: block; color: #000; }
        .message-text { line-height: 1.6; color: #333; white-space: pre-wrap; }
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
        <span style="font-size: 1.2rem; font-weight: bold; margin-left: 15px;"><?php echo $text['anndetails']; ?></span> 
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

<div class="details-card">
    <a href="main.php" class="back-link">← <?php echo $text['back']; ?></a>
    
    <div class="ann-title"><?php echo htmlspecialchars($announcement['Title']); ?></div>
    
    <table class="info-table">
        <tr class="info-row">
            <td class="info-label"><?php echo $text['postby']; ?></td>
            <td class="info-value"><?php echo htmlspecialchars($announcement['Staff_Name']); ?></td>
        </tr>
        <tr class="info-row">
            <td class="info-label"><?php echo $text['cname']; ?> / <?php echo $text['level']; ?>:</td>
            <td class="info-value">
                <?php echo htmlspecialchars($announcement['Class_Name']); ?> 
                (<?php echo htmlspecialchars($announcement['Level']); ?>)
            </td>
        </tr>
        <<tr class="info-row">
    <td class="info-label"><?php echo $text['involve']; ?>:</td>
    <td class="info-value"><?php echo htmlspecialchars($announcement['Student_Name'] ?: 'N/A'); ?></td>
</tr>
        <tr class="info-row">
            <td class="info-label"><?php echo $text['date']; ?>:</td>
            <td class="info-value"><?php echo date("D, d M Y", strtotime($announcement['Date'])); ?></td>
        </tr>
    </table>

    <div class="content-container">
        <span class="content-label"><?php echo $text['anncont']; ?>:</span>
        <div class="message-text">
            <?php echo nl2br(htmlspecialchars($announcement['Content'])); ?>
        </div>
    </div>
</div>

</body>
</html>