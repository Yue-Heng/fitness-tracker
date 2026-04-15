<div id="mySidebar" class="sidebar">
    <button onclick="w3_close()" class="close-btn">&times;</button>

    <a href="main.php"><?php echo $text['home']; ?></a>
    <a href="child_progress.php?id=<?php echo $user_id; ?>"><?php echo $text['childprog']; ?></a>
    <a href="schedule.php"><?php echo $text['schedule']; ?></a>
    <a href="register.php"><?php echo $text['register']; ?></a>
    <a href="attendance_history.php"><?php echo $text['checkattn']; ?></a>
    <a href="payments.php"><?php echo $text['payments']; ?></a>
</div>

<script>    
    function w3_open() { document.getElementById("mySidebar").classList.add("active"); }
    function w3_close() { document.getElementById("mySidebar").classList.remove("active"); }
</script>