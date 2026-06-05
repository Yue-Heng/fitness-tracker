<?php
session_start();
require '../lang.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../main.css">
    <title><?php echo $text['regsucc']; ?></title>
    <style>
        body { background-color: #f4f7f6; display: flex; align-items: center; justify-content: center; height: 100vh; margin: 0; }
        .card { background: white; padding: 40px; border-radius: 20px; box-shadow: 0 15px 35px rgba(0,0,0,0.1); text-align: center; max-width: 400px; width: 90%; }
        .icon { width: 80px; height: 80px; background: #d4edda; color: #28a745; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 40px; margin: 0 auto 20px; }
        h2 { color: #333; margin-bottom: 10px; }
        p { color: #666; margin-bottom: 30px; line-height: 1.5; }
        .btn { display: block; padding: 15px; margin-bottom: 10px; border-radius: 10px; text-decoration: none; font-weight: bold; transition: 0.3s; }
        .btn-primary { background: #28a745; color: white; }
        .btn-primary:hover { background: #218838; }
        .btn-outline { border: 2px solid #ddd; color: #555; }
        .btn-outline:hover { background: #eee; }
    </style>
</head>
<body>

<div class="card">
    <div class="icon">✓</div>
    <h2><?php echo $text['regsave']; ?>!</h2>
    <p><?php echo $text['regsucc']; ?></p>
    
    <a href="register.php" class="btn btn-primary">+ <?php echo $text['regano']; ?></a>
    <a href="main.php" class="btn btn-outline"><?php echo $text['main']; ?></a>
</div>

</body>
</html>