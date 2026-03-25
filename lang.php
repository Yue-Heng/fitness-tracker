<?php
$allowed_langs = ['en', 'ms', 'cn'];

/* 1. User selects language */
if (isset($_GET['lang']) && in_array($_GET['lang'], $allowed_langs)) {
    $_SESSION['lang'] = $_GET['lang'];

    // Save to cookie (30 days)
    setcookie("lang", $_GET['lang'], time() + (86400 * 30), "/");
}

/* 2. Detect language */
if (!isset($_SESSION['lang'])) {

    // Check cookie first
    if (isset($_COOKIE['lang']) && in_array($_COOKIE['lang'], $allowed_langs)) {
        $_SESSION['lang'] = $_COOKIE['lang'];
    } else {
        $browserLang = substr($_SERVER['HTTP_ACCEPT_LANGUAGE'], 0, 2);

        if ($browserLang == 'ms') {
            $_SESSION['lang'] = 'ms';
        } elseif ($browserLang == 'zh') {
            $_SESSION['lang'] = 'cn';
        } else {
            $_SESSION['lang'] = 'en';
        }
    }
}

$lang = $_SESSION['lang'];

/* 3. Language text */
switch ($lang) {
    case 'ms':
        $text = [
            "home" => "Laman Utama",
            "login" => "Log Masuk",
            "logout" => "Log keluar",
            "testing" => "ujian",
            "username" => "Nama Pengguna",
            "password" => "Kata Laluan",
            "error" => "Nama pengguna atau kata laluan salah.",
            "signup" => "Pengguna baru?",
            "link" => " Klik untuk Daftar!",
            "ssignup" => "Daftar",
            "fullname" => "Nama Penuh",
            "confirm_password" => "Sahkan Kata Laluan",
            "gender" => "Jantina",
            "phone" => "Nombor Telefon",
            "email" => "Alamat Emel",
            "role" => "Peranan",
            "submit" => "Daftar",
            "slogin" => "Sudah ada akaun? ",
            "slink" => "Klik untuk Log Masuk",
            "error1" => "Kata laluan tidak sepadan.",
            "error2" => "Nama pengguna sudah wujud.",
            "male" => "Lelaki",
            "female" => "Perempuan",
            "parent"=> "Ibu Bapa",
            "guardian" => "Penjaga",
            "none" => "Tiada"
        ];
        break;

    case 'cn':
        $text = [
            "home" => "主页",
            "login" => "登录",
            "logout" => "退出登录",
            "testing" => "测试",
            "username" => "用户名",
            "password" => "密码",
            "error" => "用户名或密码错误。",
            "signup" => "新用户？",
            "link" => "点击注册",
            "ssignup" => "注册",
            "fullname" => "全名",
            "confirm_password" => "确认密码",
            "gender" => "性别",
            "phone" => "电话号码",
            "email" => "电子邮件",
            "role" => "角色",
            "submit" => "注册",
            "slogin" => "已有账户？",
            "slink" => "点击登录",
            "error1" => "密码不匹配。",
            "error2" => "用户名已存在。",
            "male" => "男",
            "female" => "女",
            "parent"=> "父母",
            "guardian" => "监护人",
            "none" => "无"
        ];
        break;

    default:
        $text = [
            "home" => "Home",
            "login" => "Login",
            "logout" => "Logout",
            "testing" => "testing",
            "username" => "Username",
            "password" => "Password",
            "error" => "Incorrect username or password.",
            "signup" => "New User? ",
            "link" => "Click Here to Sign Up!",
            "ssignup" => "Sign Up",
            "fullname" => "Full Name",
            "confirm_password" => "Confirm Password",
            "gender" => "Gender",
            "phone" => "Phone Number",
            "email" => "Email Address",
            "role" => "Role",
            "submit" => "Sign Up",
            "slogin" => "Already have an account? Login",
            "slink" => "Click Here to Login",
            "error1" => "Passwords do not match.",
            "error2" => "Username already exists.",
            "male" => "Male",
            "female" => "Female",
            "parent"=> "Parent",
            "guardian" => "Guardian",
            "none" => "None"
        ];
}
?>