<?php
session_start();

include "db_connect.php";
require 'lang.php';


if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $fullname = mysqli_real_escape_string($conn, $_POST['fullname']);
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $gender = mysqli_real_escape_string($conn, $_POST['gender']);
    $number = mysqli_real_escape_string($conn, $_POST['number']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $role = mysqli_real_escape_string($conn, $_POST['role']);

    if ($password !== $confirm_password) {
        header("Location: signup.php?lang=$lang&error=1");
        exit();
    }

    $checkUser = "SELECT * FROM parent WHERE username = '$username'";
    $result = mysqli_query($conn, $checkUser);

    if (mysqli_num_rows($result) > 0) {
        header("Location: signup.php?lang=$lang&error=2");
        exit();
    }

    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    $sql = "INSERT INTO parent (Full_name, Username, Password, Gender, Role, Phone_number, Email) 
            VALUES ('$fullname', '$username', '$hashed_password', '$gender', '$role', '$number', '$email')";

    if (mysqli_query($conn, $sql)) {
        header("Location: index.php?lang=$lang&signup=success");
        exit();
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}

mysqli_close($conn);
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="main.css">
    <title><?php echo $text['signup']; ?></title>
</head>
<body>

<div class="container">
    <div class="login-box">

        <!-- Back button -->
        <a href="index.php?lang=<?php echo $lang; ?>" class="back-button">&#8592;</a>

        <h2><?php echo $text['ssignup']; ?></h2>

        <form action="signup.php?lang=<?php echo $lang; ?>" method="POST">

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

            <input type="email" name="email" placeholder="<?php echo $text['email']; ?>" required>

            
            <div class="form-group">
                <label><?php echo $text['role']; ?>:</label>
                <div class="select-wrapper">
                    <select name="role">
                        <option value="parent"><?php echo $text['parent']; ?></option>
                        <option value="guardian"><?php echo $text['guardian']; ?></option>
                        <option value="none"><?php echo $text['none']; ?></option>
                    </select>
                </div>
            </div>

            <div id="error-msg" style="display:none;"></div>

            <button type="submit"><?php echo $text['submit']; ?></button>
        </form>

        <p class="signup-text">
            <?php echo $text['slogin']; ?>
            <a href="index.php?lang=<?php echo $lang; ?>">
                <?php echo $text['slink']; ?>
            </a>
        </p>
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
}
</script>

</body>
</html>