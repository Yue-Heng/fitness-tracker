<div id="mySidebar" class="sidebar">
    <button onclick="w3_close()" class="close-btn">&times;</button>
    <a href="main.php"><?php echo $text['home']; ?></a>
    <a href="admin_dashboard.php"><?php echo $text['adashboard']; ?></a>
    <a href="schedule.php"><?php echo $text['schedule']; ?></a>
    <a href="staff.php"><?php echo $text['stafflist']; ?></a>
    <a href="studentlist.php"><?php echo $text['viewslist']; ?></a>
    <a href="parentlist.php"><?php echo $text['viewplist']; ?></a>
    <a href="check_payment.php"><?php echo $text['cpayment']; ?></a>
</div>

<script>    
    function w3_open() { document.getElementById("mySidebar").classList.add("active"); }
    function w3_close() { document.getElementById("mySidebar").classList.remove("active"); }
</script>