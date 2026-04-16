<?php
session_start();
include '../db_connect.php'; 
require '../lang.php'; 

// Security: Ensure parent is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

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
    $selected_class  = $_POST['class_id']; // New: Captured from dropdown

    // Calculate Age automatically
    $birthDate = new DateTime($dob);
    $today     = new DateTime('today');
    $age       = $birthDate->diff($today)->y;

    // 1. Insert into student table
    $stmt = $conn->prepare("INSERT INTO student (User_ID, Name, Age, Gender, School, DOB, HStatus, Emergency_Name, Emergency_Phone, Relationship) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isisssssss", $parent_id, $name, $age, $gender, $school, $dob, $hstatus, $emergency_name, $emergency_phone, $relationship);

    if ($stmt->execute()) {
        $new_student_id = $conn->insert_id;

        // 2. ENROLLMENT LOGIC: Link student to the chosen class
        // This ensures they appear in the attendance list for the specific class selected
        if (!empty($selected_class)) {
            $enroll_stmt = $conn->prepare("INSERT INTO class_enrollment (Stud_ID, Class_ID) VALUES (?, ?)");
            $enroll_stmt->bind_param("ii", $new_student_id, $selected_class);
            $enroll_stmt->execute();
        }

        header("Location: register_success.php");
        exit();
    } else {
        $error = "Registration failed: " . $conn->error;
    }
}

// 3. FETCH CLASSES FOR DROPDOWN
// We fetch DISTINCT class names so parents don't see duplicate names for different dates
$class_list = $conn->query("SELECT Class_ID, Class_Name FROM class WHERE Status = 'Ongoing' GROUP BY Class_Name");
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Register Child</title>
    <link rel="stylesheet" href="../main.css">
    <link rel="stylesheet" href="user.css">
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
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="header">
     <div class="header-left">
        <button class="open-btn" onclick="w3_open()">☰</button>
        <h1><?php echo $text['register'] ?? 'Register Child'; ?></h1> 
    </div>
</div>

<div class="form-container">
    <h2 style="text-align: center; color: #333;">Child Registration</h2>
    
    <?php if(isset($error)) echo "<p style='color:red;'>$error</p>"; ?>

    <form method="POST" action="">
        <div class="section-title">Step 1: Child's Details</div>
        
        <div class="form-group">
            <label>Full Name</label>
            <input type="text" name="name" required placeholder="Full name of the child">
        </div>

        <div class="row">
            <div class="col">
                <label>Date of Birth</label>
                <input type="date" name="dob" required>
            </div>
            <div class="col">
                <label>Gender</label>
                <select name="gender" required>
                    <option value="Male">Male</option>
                    <option value="Female">Female</option>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label>School Name</label>
            <input type="text" name="school" placeholder="e.g., SJKC ABC">
        </div>

        <div class="form-group">
            <label>Health Status</label>
            <textarea name="hstatus" rows="2" placeholder="Allergies, medical conditions..."></textarea>
        </div>

        <div class="section-title">Step 2: Class Selection</div>
        <div class="form-group">
            <label>Which class is the child joining?</label>
            <select name="class_id" required>
                <option value="" disabled selected>-- Select Class --</option>
                <?php while($row = $class_list->fetch_assoc()): ?>
                    <option value="<?php echo $row['Class_ID']; ?>">
                        <?php echo htmlspecialchars($row['Class_Name']); ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>

        <div class="section-title">Step 3: Emergency Contact</div>
        <div class="form-group">
            <label>Contact Person Name</label>
            <input type="text" name="emergency_name" required>
        </div>

        <div class="row">
            <div class="col">
                <label>Phone Number</label>
                <input type="tel" name="emergency_phone" required>
            </div>
            <div class="col">
                <label>Relationship</label>
                <select name="relationship" required>
                    <option value="Father">Father</option>
                    <option value="Mother">Mother</option>
                    <option value="Guardian">Guardian</option>
                    <option value="Other">Other</option>
                </select>
            </div>
        </div>

        <button type="submit" class="btn-submit">Complete Registration & Enroll</button>
    </form>
</div>

<script>
function w3_open() { document.getElementById("mySidebar").classList.toggle("active"); }
</script>

</body>
</html>