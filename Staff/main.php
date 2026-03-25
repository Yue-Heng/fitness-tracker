<?php
session_start();

/* If user not logged in → redirect */
if (!isset($_SESSION['staff'])) {
    header("Location: ../index.php");
    exit();
}

/* Prevent back button cache */
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

require '../lang.php';
?>

<!DOCTYPE html>
<html>
<head>
    <link rel="stylesheet" href="../main.css">
    <title><?php echo $text['home']; ?></title>
</head>

<body>

<div class="header">
    <h1><?php echo $text['home']; ?></h1> 

    <div class="header-right">

        <div class="dropdown-wrapper">
            <select name="lang" id="lang" onchange="changeLang(this.value)">
                <option value="en" <?php if($lang=='en') echo 'selected'; ?>>EN</option>
                <option value="ms" <?php if($lang=='ms') echo 'selected'; ?>>BM</option>
                <option value="cn" <?php if($lang=='cn') echo 'selected'; ?>>中文</option>
            </select>
        </div>

        <a href="../logout.php ?>">
        <?php echo $text['logout']; ?>
    </a>
    </div>
</div>



<p><?php echo $text['testing']; ?></p>

</body>

<script>
function changeLang(lang) {
    window.location.href = 'main.php?lang=' + lang;
}
</script>

</html>