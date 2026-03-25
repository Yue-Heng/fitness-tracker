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

    // --- Check User Table ---
    $stmt = $conn->prepare("SELECT password FROM user WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {

        if (password_get_info($row['password'])['algo'] !== 0) {
            if (password_verify($password, $row['password'])) {
                $_SESSION['user'] = $username;
                $_SESSION['role'] = 'user';

                header("Location: User/main.php?lang=$lang");
                exit();
            }
        } else {
            if ($row['password'] === $password) {
                $_SESSION['user'] = $username;
                $_SESSION['role'] = 'user';

                header("Location: User/main.php?lang=$lang");
                exit();
            }
        }

    } else {
        // --- Check Staff Table ---
        $stmt = $conn->prepare("SELECT password FROM staff WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {

            if (password_get_info($row['password'])['algo'] !== 0) {
                if (password_verify($password, $row['password'])) {
                    $_SESSION['user'] = $username;
                    $_SESSION['role'] = 'staff';

                    header("Location: Staff/main.php?lang=$lang");
                    exit();
                }
            } else {
                if ($row['password'] === $password) {
                    $_SESSION['user'] = $username;
                    $_SESSION['role'] = 'staff';

                    header("Location: Staff/main.php?lang=$lang");
                    exit();
                }
            }
        }
    }

    // ❌ login failed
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