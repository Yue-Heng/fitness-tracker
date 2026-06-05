<?php
session_start();
include '../db_connect.php'; 
require '../lang.php'; 

// Security: Ensure parent is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}
$user_id = $_SESSION['user_id'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $parent_id       = $_SESSION['user_id'];
    $name            = $_POST['name'];
    $dob             = $_POST['dob'];
    $gender          = $_POST['gender'];
    $school          = $_POST['school'];
    $hstatus         = $_POST['hstatus'];
    $emergency_name  = $_POST['emergency_name'];
    $emergency_phone = $_POST['emergency_phone'];
    $relationship    = $_POST['relationship'];

    // Calculate Age automatically
    $birthDate = new DateTime($dob);
    $today     = new DateTime('today');
    $age       = $birthDate->diff($today)->y;

    // 1. Insert into student table
    $stmt = $conn->prepare("INSERT INTO student (Parent_ID, Name, Age, Gender, School, DOB, HStatus, Emergency_Name, Emergency_Phone, Relationship) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isisssssss", $parent_id, $name, $age, $gender, $school, $dob, $hstatus, $emergency_name, $emergency_phone, $relationship);

    if ($stmt->execute()) {
        // 2. Get the newly generated student ID
        $new_student_id = $conn->insert_id;

        // 3. AUTOMATION: Fetch student's custom fee if defined, or set your standard default rate
        // We'll set a default of 50.00 if your student database table relies on a global tuition structure.
        $initial_fee = 60.00; 
        $current_month_year = date("F Y"); // Dynamic generation tracking string, e.g., "May 2026"
        $due_date = date("Y-m-d");         // Bill becomes due immediately on registration day
        $initial_status = 'Unpaid';

        // 4. Generate the corresponding billing row profile automatically
        $stmt_bill = $conn->prepare("INSERT INTO billing (Parent_ID, Stud_ID, Amount_Due, Month_Year, Status, Due_Date) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt_bill->bind_param("iidsss", $parent_id, $new_student_id, $initial_fee, $current_month_year, $initial_status, $due_date);
        $stmt_bill->execute();

        // Redirect safely out to your transaction success page frame
        header("Location: register_success.php");
        exit();
    } else {
        $error = "Registration failed: " . $conn->error;
    }
}

// 5. FETCH CLASSES FOR DROPDOWN
$class_list = $conn->query("SELECT Class_ID, Class_Name FROM class WHERE Status = 'Ongoing' GROUP BY Class_Name");
?>

<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $text['regchild']; ?></title>
    <link rel="stylesheet" href="../main.css">
    <link rel="stylesheet" href="user.css">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet" />
    <style>
        body { background-color: #f4f7f6; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .form-container { max-width: 650px; margin: 40px auto; padding: 30px; background: #fff; border-radius: 15px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); }
        .section-title { margin: 25px 0 15px; padding-bottom: 8px; border-bottom: 2px solid #e9ecef; color: #28a745; font-weight: bold; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 6px; font-weight: 600; color: #495057; }
        input, select, textarea { width: 100%; padding: 12px; border: 1px solid #ced4da; border-radius: 8px; box-sizing: border-box; }
        .row { display: flex; gap: 20px; }
        .col { flex: 1; }
        .btn-submit { background: #28a745; color: white; border: none; padding: 15px; border-radius: 8px; cursor: pointer; width: 100%; font-size: 17px; font-weight: bold; margin-top: 20px; transition: 0.3s; }
        .btn-submit:hover { background: #218838; transform: translateY(-2px); }

        /* ── Mobile ── */
        @media (max-width: 768px) {
            body {
                overflow-x: hidden;
            }
            .form-container {
                margin: 12px auto;
                padding: 20px 16px;
                border-radius: 12px;
                box-shadow: 0 4px 10px rgba(0,0,0,0.07);
            }

            .form-container h2 {
                font-size: 1.2rem;
                margin-bottom: 4px;
            }

            /* Stack two-column rows vertically */
            .row {
                flex-direction: column;
                gap: 0;
            }

            .col {
                width: 100%;
                margin-bottom: 15px;
            }

            /* Bigger touch targets for inputs */
            input, select, textarea {
                padding: 14px 12px;
                font-size: 1rem;
            }

            label { font-size: 0.9rem; }

            .section-title {
                font-size: 0.95rem;
                margin: 20px 0 12px;
            }

            .btn-submit {
                padding: 16px;
                font-size: 1rem;
                border-radius: 10px;
            }
            .btn-submit:hover { transform: none; }
        }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="header">
     <div class="header-left">
        <button class="open-btn" onclick="w3_open()">☰</button>
        <a href="main.php" class="home-link">
            <span class="material-symbols-outlined">home</span>
        </a>
        <h1><?php echo $text['regchild']; ?></h1> 
    </div>
    <div class="header-right">
            <div class="dropdown-wrapper">
                <select name="lang" id="lang" onchange="changeLang(this.value)">
                    <option value="en" <?php if($lang=='en') echo 'selected'; ?>>EN</option>
                    <option value="ms" <?php if($lang=='ms') echo 'selected'; ?>>BM</option>
                    <option value="cn" <?php if($lang=='cn') echo 'selected'; ?>>中文</option>
                </select>
            </div>
            <a href="../logout.php"><?php echo $text['logout']; ?></a>
        </div>
</div>

<div class="form-container">
    <h2 style="text-align: center; color: #333;"><?php echo $text['childreg']; ?></h2>
    
    <?php if(isset($error)) echo "<p style='color:red;'>$error</p>"; ?>

    <form method="POST" action="">
        <div class="section-title"><?php echo $text['step1']; ?></div>
        
        <div class="form-group">
            <label><?php echo $text['fullname']; ?></label>
            <input type="text" name="name" required placeholder="<?php echo htmlspecialchars($text['fullnamec'] ?? 'Enter Full Name'); ?>">
        </div>

        <div class="row">
            <div class="col">
                <label><?php echo $text['dob']; ?></label>
                <input type="date" name="dob" required>
            </div>
            <div class="col">
                <label><?php echo $text['gender']; ?></label>
                <select name="gender" required>
                    <option value="Male"><?php echo $text['male']; ?></option>
                    <option value="Female"><?php echo $text['female']; ?></option>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label><?php echo $text['schoolname']; ?></label>
            <input type="text" name="school" placeholder="e.g., SJKC ABC">
        </div>

        <div class="form-group">
            <label><?php echo $text['hstatus']; ?></label>
            <textarea name="hstatus" rows="2" placeholder="<?php echo $text['allergy']; ?>..."></textarea>
        </div>

        <div class="section-title"><?php echo $text['step2']; ?></div>
        <div class="form-group">
            <label><?php echo $text['contactpname']; ?></label>
            <input type="text" name="emergency_name" required>
        </div>

        <div class="row">
            <div class="col">
                <label><?php echo $text['phone']; ?></label>
                <input type="tel" name="emergency_phone" required>
            </div>
            <div class="col">
                <label><?php echo $text['Relationship']; ?></label>
                <select name="relationship" required>
                    <option value="Father"><?php echo $text['father']; ?></option>
                    <option value="Mother"><?php echo $text['mother']; ?></option>
                    <option value="Guardian"><?php echo $text['guardian']; ?></option>
                </select>
            </div>
        </div>

        <button type="submit" class="btn-submit"><?php echo $text['complete']; ?></button>
    </form>
</div>

<script>
function w3_open() { document.getElementById("mySidebar").classList.toggle("active"); }
function w3_close() { document.getElementById("mySidebar").classList.remove("active"); }
function changeLang(lang) {
    const url = new URL(window.location.href);
    url.searchParams.set('lang', lang);
    window.location.href = url.toString();
}
</script>

</body>
</html>