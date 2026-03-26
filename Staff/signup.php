<?php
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

    if ($password !== $confirm_password) {
        header("Location: signup.php?lang=$lang&error=1");
        exit();
    }

    $checkUser = "SELECT * FROM staff WHERE username = '$username'";
    $result = mysqli_query($conn, $checkUser);
    

    if (mysqli_num_rows($result) > 0) {
        header("Location: signup.php?lang=$lang&error=2");
        exit();
    }

    $checkName = "SELECT * FROM staff WHERE Full_name = '$fullname'";
$resultName = mysqli_query($conn, $checkName);

if (mysqli_num_rows($resultName) > 0) {
    header("Location: signup.php?lang=$lang&error=3");
    exit();
}

    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    $sql = "INSERT INTO staff (Full_name, Username, Password, Gender, Phone_number) 
            VALUES ('$fullname', '$username', '$hashed_password', '$gender', '$number')";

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
    <title><?php echo $text['signup']; ?></title>

</head>

<body>

<div class="container">
    <div class="login-box">

        <!-- Back button -->
        <a href="staff.php?lang=<?php echo $lang; ?>" class="back-button">&#8592;</a>

        <h2><?php echo $text['add']; ?></h2>

        <form id="signupForm" action="signup.php?lang=<?php echo $lang; ?>" method="POST">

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

            <div id="error-msg" style="display:none; color:red;"></div>

            <button type="submit"><?php echo $text['add']; ?></button>
        </form>
        </p>
    </div>
</div>

<!-- ✅ Popup -->
<div id="popup" class="popup-overlay">
    <div class="popup-box">
        <h2><?php echo $text['success'] ?? 'Success!'; ?></h2>
        <p><?php echo $text['success_msg'] ?? 'Account created successfully.'; ?></p>

        <button class="btn-back" onclick="goMain()">Back</button>
        <button class="btn-add" onclick="addMore()">Add More</button>
    </div>
</div>

<script>
const urlParams = new URLSearchParams(window.location.search);
const errorEl = document.getElementById('error-msg');

if (urlParams.get('error') === '1') {
    errorEl.innerText = "<?php echo $text['error1']; ?>";
    errorEl.style.display = 'block';
} else if (urlParams.get('error') === '2') {
    errorEl.innerText = "<?php echo $text['error2']; ?>";
    errorEl.style.display = 'block';
}else if (urlParams.get('error') === '3') {
    errorEl.innerText = "<?php echo $text['error3']; ?>";
    errorEl.style.display = 'block';
}

// ✅ Show popup if success
<?php if ($success): ?>
    document.getElementById("popup").style.display = "flex";

    // Auto clear form
    document.getElementById("signupForm").reset();
<?php endif; ?>

function goMain() {
    window.location.href = "staff.php?lang=<?php echo $lang; ?>";
}

function addMore() {
    window.location.href = "signup.php?lang=<?php echo $lang; ?>";
}
</script>

</body>
</html>