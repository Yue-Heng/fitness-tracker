<div id="mySidebar" class="sidebar">
    <button onclick="w3_close()" class="close-btn">&times;</button>

    <div class="sidebar-lang">
        <select name="lang" id="sidebar-lang-select" onchange="changeLang(this.value)">
            <option value="en" <?php if($lang=='en') echo 'selected'; ?>>EN</option>
            <option value="ms" <?php if($lang=='ms') echo 'selected'; ?>>BM</option>
            <option value="cn" <?php if($lang=='cn') echo 'selected'; ?>>中文</option>
        </select>
    </div>

    <a href="main.php"><?php echo $text['home']; ?></a>
    <a href="child_details.php"><?php echo $text['childdet']; ?></a>
    <a href="schedule.php"><?php echo $text['schedule']; ?></a>
    <a href="register.php"><?php echo $text['register']; ?></a>
    <a href="attendance_history.php"><?php echo $text['checkattn']; ?></a>
    <a href="payment.php"><?php echo $text['payments']; ?></a>

    <div class="sidebar-bottom">
        <a href="../logout.php" class="sidebar-logout"><?php echo $text['logout']; ?></a>
    </div>
</div>