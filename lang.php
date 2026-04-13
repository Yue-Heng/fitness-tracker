<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$allowed_langs = ['en', 'ms', 'cn'];

/* 1. User selects language */
if (isset($_GET['lang']) && in_array($_GET['lang'], $allowed_langs)) {
    $_SESSION['lang'] = $_GET['lang'];
    setcookie("lang", $_GET['lang'], time() + (86400 * 30), "/");
}

/* 2. Detect language */
if (!isset($_SESSION['lang'])) {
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
            "logout" => "Log Keluar",
            "testing" => "Ujian",
            "username" => "Nama Pengguna",
            "password" => "Kata Laluan",
            "error" => "Nama pengguna atau kata laluan salah.",
            "signup" => "Pengguna baru?",
            "link" => "Klik untuk Daftar!",
            "ssignup" => "Daftar",
            "fullname" => "Nama Penuh",
            "confirm_password" => "Sahkan Kata Laluan",
            "gender" => "Jantina",
            "phone" => "Nombor Telefon",
            "email" => "Alamat Emel",
            "role" => "Peranan",
            "submit" => "Daftar",
            "slogin" => "Sudah ada akaun?",
            "slink" => "Klik untuk Log Masuk",
            "error1" => "Kata laluan tidak sepadan.",
            "error2" => "Nama pengguna sudah wujud.",
            "error3" => "Nama penuh sudah wujud.",
            "male" => "Lelaki",
            "female" => "Perempuan",
            "parent"=> "Ibu Bapa",
            "guardian" => "Penjaga",
            "none" => "Tiada",
            "stafflist" => "Senarai Jurulatih",
            "add" => "Tambah Jurulatih Baharu",
            "success" => "Berjaya!",
            "success_msg" => "Akaun telah berjaya didaftarkan.",
            "show" => "Papar",
            "entries" => "rekod",
            "no_found" => "Tiada jurulatih ditemui.",
            "edit" => "Kemas Kini",
            "delete" => "Padam",
            "back" => "Kembali",
            "confirm_del" => "Adakah anda pasti mahu memadam jurulatih ini?",
            "schedule" => "Lihat Jadual Kelas",
            "cschedule" => "Jadual Kelas Bulanan",
            "date" => "Tarikh",
            "cname" => "Nama Kelas",
            "status" => "Status",
            "ongoing" => "Sedang Berterusan",
            "completed" => "Selesai",
            "canceled" => "Dibatalkan",
            "view" => "Lihat",
            "save" =>"Simpan Perubahan",
            "profile" => "Profil Saya",
            "cdetails" => "Butiran Kelas",
            "add_class" => "Tambah Kelas Baharu",
            "c_details_label" => "Penerangan Kelas",
            "instructor" => "Jurulatih",
            "cpassword"        => "Tukar Kata Laluan?",
            "current_password" => "Kata Laluan Semasa",
            "new_password"     => "Kata Laluan Baharu",
            "error_mismatch"   => "Kata laluan baharu tidak sepadan.",
            "error_wrong_pass" => "Kata laluan semasa adalah salah.",
            "update_success"   => "Kata laluan telah berjaya dikemas kini!",
            "staffinfo" => "Butiran Jurulatih",
            "userinfo" => "Butiran Pengguna",
            "attendance" => "Tanda Kehadiran",
            "announcement" => "Buat pengumuman",
            "sname" => "Nama Murid",
            "present" => "Hadir",
            "absent" => "Tidak Hadir",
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
            "error3" => "姓名已存在。",
            "male" => "男",
            "female" => "女",
            "parent"=> "父母",
            "guardian" => "监护人",
            "none" => "无",
            "stafflist" => "教练名单",
            "add" => "添加新教练",
            "success" => "成功！",
            "success_msg" => "账户已成功创建。",
            "show" => "显示",
            "entries" => "条目",
            "no_found" => "未找到教练。",
            "edit" => "编辑",
            "delete" => "删除",
            "back" => "返回",
            "confirm_del" => "您确定要删除这位教练吗？",
            "schedule" => "查看课程表",
            "cschedule" => "每月课程表",
            "date" => "日期",
            "cname" => "类名",
            "status" => "状态",
            "ongoing" => "进行中",
            "completed" => "已完成",
            "canceled" => "已取消",
            "view" => "查看",
            "save" => "保存更改",
            "profile" => "我的个人资料",
            "cdetails" => "课程详情",
            "add_class" => "添加新课程",
            "c_details_label" => "课程描述",
            "instructor" => "教练",
            "staffinfo" => "教练详情",
            "cpassword"        => "更改密码?",
            "current_password" => "当前密码",
            "new_password"     => "新密码",
            "error_mismatch"   => "新密码不匹配。",
            "error_wrong_pass" => "当前密码错误。",
            "update_success"   => "密码更新成功！",
            "userinfo" => "用户详情",
            "attendance" => "点名",
            "announcement" => "发公告",
            "sname" => "学生名字",
            "present" => "出席",
            "absent" => "缺席",
            
        ];
        break;

    default: // EN
        $text = [
            "home" => "Home",
            "login" => "Login",
            "logout" => "Logout",
            "testing" => "Testing",
            "username" => "Username",
            "password" => "Password",
            "error" => "Incorrect username or password.",
            "signup" => "New User?",
            "link" => "Click Here to Sign Up!",
            "ssignup" => "Sign Up",
            "fullname" => "Full Name",
            "confirm_password" => "Confirm Password",
            "gender" => "Gender",
            "phone" => "Phone Number",
            "email" => "Email Address",
            "role" => "Role",
            "submit" => "Sign Up",
            "slogin" => "Already have an account?",
            "slink" => "Click Here to Login",
            "error1" => "Passwords do not match.",
            "error2" => "Username already exists.",
            "error3" => "Full name already exists.",
            "male" => "Male",
            "female" => "Female",
            "parent"=> "Parent",
            "guardian" => "Guardian",
            "none" => "None",
            "stafflist" => "Coach List",
            "add" => "Add New Coach",
            "success" => "Success!",
            "success_msg" => "Account created successfully.",
            "show" => "Show",
            "entries" => "entries",
            "no_found" => "No coaches found.",
            "edit" => "Edit",
            "delete" => "Delete",
            "back" => "Back",
            "confirm_del" => "Are you sure you want to delete this coach?",
            "staffinfo" => "Staff Information",
            "schedule" => "View Class Schedule",
            "cschedule" => "Monthly Class Schedule",
            "date" => "Date",
            "cname" => "Class Name",
            "status" => "Status",
            "ongoing" => "Ongoing",
            "completed" => "Completed",
            "canceled" => "Canceled",
            "view" => "View",
            "save" =>"Save Changes",
            "profile" => "My Profile",
            "cdetails" => "Class Details",
            "add_class" => "Add New Class",
            "c_details_label" => "Class Description",
            "instructor" => "Instructor",
            "cpassword" => "Change Password?",
            "edit_profile" => "Edit Profile",
            "current_password" => "Current Password",
            "new_password"     => "New Password",
            "error_mismatch"   => "New passwords do not match.",
            "error_wrong_pass" => "Current password is incorrect.",
            "update_success"   => "Password updated successfully!",
            "userinfo" => "User Information",
            "welcome" => "Welcome Back",
            "attendance" => "Mark Attendance",
            "announcement" => "Make announcement",
            "sname" => "Student Name",
            "present" => "Present",
            "absent" => "Absent",

        ];
}
?>