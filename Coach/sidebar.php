<div id="mySidebar" class="sidebar">
    <button onclick="w3_close()" class="close-btn">&times;</button>
    <a href="main.php"><?php echo $text['home']; ?></a>
    <a href="staff_details.php?id=<?php echo $user_id; ?>"><?php echo $text['profile']; ?></a>
    <a href="schedule.php"><?php echo $text['schedule']; ?></a>
    <a href="studentlist.php"><?php echo $text['viewslist']; ?></a>
    <a href="parentlist.php"><?php echo $text['viewplist']; ?></a>
</div>

<script>    
    function w3_open() { document.getElementById("mySidebar").classList.add("active"); }
    function w3_close() { document.getElementById("mySidebar").classList.remove("active"); }
</script>