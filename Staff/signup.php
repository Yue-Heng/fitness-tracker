<?php
include('../db_connect.php');

$lang = $_GET['lang'] ?? 'en';

if ($lang == 'ms') {
    $text = [
        "signup" => "Daftar",
        "fullname" => "Nama Penuh",
        "username" => "Nama Pengguna",
        "password" => "Kata Laluan",
        "confirm_password" => "Sahkan Kata Laluan",
        "gender" => "Jantina",
        "phone" => "Nombor Telefon",
        "email" => "Alamat Emel",
        "role" => "Peranan",
        "submit" => "Daftar",
        "login" => "Sudah ada akaun? ",
        "link" => "Klik untuk Log Masuk",
        "error1" => "Kata laluan tidak sepadan.",
        "error2" => "Nama pengguna sudah wujud.",
        "male" => "Lelaki",
        "female" => "Perempuan",
        "parent"=> "Ibu Bapa",
        "guardian" => "Penjaga",
        "none" => "Tiada"
    ];
} elseif ($lang == 'cn') {
    $text = [
        "signup" => "注册",
        "fullname" => "全名",
        "username" => "用户名",
        "password" => "密码",
        "confirm_password" => "确认密码",
        "gender" => "性别",
        "phone" => "电话号码",
        "email" => "电子邮件",
        "role" => "角色",
        "submit" => "注册",
        "login" => "已有账户？",
        "link" => "点击登录",
        "error1" => "密码不匹配。",
        "error2" => "用户名已存在。",
        "male" => "男",
        "female" => "女",
        "parent"=> "父母",
        "guardian" => "监护人",
        "none" => "无"
    ];
    
} else {
    $text = [
        "signup" => "Sign Up",
        "fullname" => "Full Name",
        "username" => "Username",
        "password" => "Password",
        "confirm_password" => "Confirm Password",
        "gender" => "Gender",
        "phone" => "Phone Number",
        "email" => "Email Address",
        "role" => "Role",
        "submit" => "Sign Up",
        "login" => "Already have an account? Login",
        "link" => "Click Here to Login",
        "error1" => "Passwords do not match.",
        "error2" => "Username already exists.",
        "male" => "Male",
        "female" => "Female",
        "parent"=> "Parent",
        "guardian" => "Guardian",
        "none" => "None"
    ];
}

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

    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    $sql = "INSERT INTO staff (Full_name, Username, Password, Gender, Phone_number) 
            VALUES ('$fullname', '$username', '$hashed_password', '$gender', '$number')";

    if (mysqli_query($conn, $sql)) {
        header("Location: login.php?lang=$lang&signup=success");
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
    <link rel="stylesheet" href="main.css">
    <title><?php echo $text['signup']; ?></title>
</head>
<body>

<div class="container">
    <div class="login-box">

        <!-- Back button -->
        <a href="login.php?lang=<?php echo $lang; ?>" class="back-button">&#8592;</a>

        <h2><?php echo $text['signup']; ?></h2>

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

            <div id="error-msg" style="display:none;"></div>

            <button type="submit"><?php echo $text['submit']; ?></button>
        </form>

        <p class="signup-text">
            <?php echo $text['login']; ?>
            <a href="login.php?lang=<?php echo $lang; ?>">
                <?php echo $text['link']; ?>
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