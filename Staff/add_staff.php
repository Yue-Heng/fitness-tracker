<?php
session_start();
// Security: Only allow logged-in users
if (!isset($_SESSION['user'])) {
    header("Location: ../index.php");
    exit();
}

include('../db_connect.php');

/* Prevent back button cache */
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

require '../lang.php';

$success = false;

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $fullname = mysqli_real_escape_string($conn, $_POST['fullname']);
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $gender = mysqli_real_escape_string($conn, $_POST['gender']);
    $number = mysqli_real_escape_string($conn, $_POST['number']);
    $role = 'Coach'; // <--- Set the role here

    if ($password !== $confirm_password) {
        header("Location: add_staff.php?lang=$lang&error=1");
        exit();
    }

    $checkUser = "SELECT * FROM staff WHERE username = '$username'";
    $result = mysqli_query($conn, $checkUser);
    
    if (mysqli_num_rows($result) > 0) {
        header("Location: add_staff.php?lang=$lang&error=2");
        exit();
    }

    $checkName = "SELECT * FROM staff WHERE Full_name = '$fullname'";
    $resultName = mysqli_query($conn, $checkName);

    if (mysqli_num_rows($resultName) > 0) {
        header("Location: add_staff.php?lang=$lang&error=3");
        exit();
    }

    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Added 'Role' to the column list and '$role' to the values
    $sql = "INSERT INTO staff (Full_name, Username, Password, Gender, Phone_number, Role) 
            VALUES ('$fullname', '$username', '$hashed_password', '$gender', '$number', '$role')";

    if (mysqli_query($conn, $sql)) {
        $success = true;
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}

mysqli_close($conn);
?>

<!DOCTYPE html>
<html>
<head>
    <link rel="stylesheet" href="../main.css">
    <link rel="stylesheet" href="staff.css"> <title><?php echo $text['signup']; ?></title>
</head>

<body>

<div class="container">
    <div class="login-box">
        <a href="staff.php?lang=<?php echo $lang; ?>" class="back-button">&#8592;</a>

        <h2><?php echo $text['add']; ?></h2>

        <form id="signupForm" action="add_staff.php?lang=<?php echo $lang; ?>" method="POST">

            <input type="text" name="fullname" placeholder="<?php echo $text['fullname']; ?>" required>
            <input type="text" name="username" placeholder="<?php echo $text['username']; ?>" required>
            <input type="password" name="password" placeholder="<?php echo $text['password']; ?>" required>
            <input type="password" name="confirm_password" placeholder="<?php echo $text['confirm_password']; ?>" required>

            <div class="form-group">
                <label><?php echo $text['gender']; ?>:</label>
                <div class="select-wrapper">
                    <select name="gender">
                        <option value="male"><?php echo $text['male']; ?></option>
                        <option value="female"><?php echo $text['female']; ?></option>
                    </select>
                </div>
            </div>

            <input type="tel" name="number" placeholder="<?php echo $text['phone']; ?>" 
                   pattern="01[0-9]{8,9}" required>

            <div id="error-msg" style="display:none; color:red; margin-bottom: 10px;"></div>

            <button type="submit"><?php echo $text['add']; ?></button>
        </form>
    </div>
</div>

<div id="popup" class="popup-overlay" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); justify-content: center; align-items: center; z-index: 1000;">
    <div class="popup-box" style="background: white; padding: 30px; border-radius: 8px; text-align: center;">
        <h2><?php echo $text['success'] ?? 'Success!'; ?></h2>
        <p><?php echo $text['success_msg'] ?? 'Coach added successfully.'; ?></p>

        <button class="btn-back" onclick="goMain()" style="padding: 10px 20px; cursor: pointer;">Back to List</button>
        <button class="btn-add" onclick="addMore()" style="padding: 10px 20px; cursor: pointer; background: #28a745; color: white; border: none;">Add Another</button>
    </div>
</div>

<script>
const urlParams = new URLSearchParams(window.location.search);
const errorEl = document.getElementById('error-msg');

// Error message logic
if (urlParams.get('error') === '1') {
    errorEl.innerText = "<?php echo $text['error1'] ?? 'Passwords do not match'; ?>";
    errorEl.style.display = 'block';
} else if (urlParams.get('error') === '2') {
    errorEl.innerText = "<?php echo $text['error2'] ?? 'Username already exists'; ?>";
    errorEl.style.display = 'block';
} else if (urlParams.get('error') === '3') {
    errorEl.innerText = "<?php echo $text['error3'] ?? 'Full name already exists'; ?>";
    errorEl.style.display = 'block';
}

// Show popup if success
<?php if ($success): ?>
    document.getElementById("popup").style.display = "flex";
<?php endif; ?>

function goMain() {
    window.location.href = "staff.php?lang=<?php echo $lang; ?>";
}

function addMore() {
    window.location.href = "add_staff.php?lang=<?php echo $lang; ?>";
}
</script>

</body>
</html>