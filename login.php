<?php
session_start();
include "db_connect.php";
require 'lang.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    if (!isset($_POST['username']) || !isset($_POST['password'])) {
        header("Location: login.php?lang=$lang");
        exit();
    }

    $username = $_POST['username'];
    $password = $_POST['password'];

    // --- STEP 1: CHECK PARENT TABLE ---
    $stmt = $conn->prepare("SELECT password, Parent_ID FROM parent WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        // Password Verification
        if (password_get_info($row['password'])['algo'] !== 0) {
            $is_valid = password_verify($password, $row['password']);
        } else {
            $is_valid = ($row['password'] === $password);
        }

        if ($is_valid) {
            $_SESSION['user'] = $username;
            $_SESSION['user_id'] = $row['Parent_ID'];
            $_SESSION['role'] = 'parent'; // Specifically set role to parent

            header("Location: User/main.php?lang=$lang");
            exit();
        }
    } 

  // --- STEP 2: CHECK STAFF TABLE ---
    $stmt = $conn->prepare("SELECT password, Staff_ID, Role FROM staff WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        // Password Verification
        if (password_get_info($row['password'])['algo'] !== 0) {
            $is_valid = password_verify($password, $row['password']);
        } else {
            $is_valid = ($row['password'] === $password);
        }

        if ($is_valid) {
            $_SESSION['user'] = $username;
            $_SESSION['user_id'] = $row['Staff_ID'];
            $_SESSION['role'] = $row['Role']; // Stores 'Admin' or 'Coach'

            // --- REDIRECTION LOGIC BASED ON ROLE ---
            if ($row['Role'] === 'Coach') {
                header("Location: Coach/main.php?lang=$lang");
            } else if ($row['Role'] === 'Admin') {
                header("Location: Staff/main.php?lang=$lang");
            } else {
                // Fallback for any other staff roles
                header("Location: Staff/main.php?lang=$lang");
            }
            exit();
        }
    }

    // ❌ If code reaches here, login failed for both tables
    header("Location: login.php?lang=$lang&error=1");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <link rel="stylesheet" href="main.css">
    <title><?php echo $text['login']; ?></title>
</head>
<body>

<div class="container">
    <div class="login-box">
        <!-- Back arrow -->
        <a href="index.php?lang=<?php echo $lang; ?>" class="back-button">&#8592;</a>

        <h2><?php echo $text['login']; ?></h2>

        <form action="login.php?lang=<?php echo $lang; ?>" method="POST">
            <input type="text" name="username" placeholder="<?php echo $text['username']; ?>" required>
            <input type="password" name="password" placeholder="<?php echo $text['password']; ?>" required>

            <div id="error-msg" style="display:none; color:red;">
                <?php echo $text['error']; ?>
            </div>

            <button type="submit"><?php echo $text['login']; ?></button>
        </form>

        <p class="signup-text">
            <?php echo $text['signup']?>
            <a href="signup.php?lang=<?php echo $lang; ?>">
                <?php echo $text['link']; ?>
            </a>
        </p>
    </div>
</div>

<script>
const urlParams = new URLSearchParams(window.location.search);
if (urlParams.has('error')) {
    document.getElementById('error-msg').style.display = 'block';
}
</script>

</body>
</html>