<?php
session_start();
include '../db_connect.php'; 
require '../lang.php'; 

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// 1. Fetch Students
$student_query = "SELECT Name, Level FROM student WHERE Parent_ID = ?";
$stmt = $conn->prepare($student_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$students = $stmt->get_result();

$events = [];

// 2. Map Classes to Events
while($student = $students->fetch_assoc()) {
    $level = $student['Level'];
    $name = $student['Name'];
    
    $class_query = "SELECT * FROM class WHERE Level = ? AND Status NOT IN ('Canceled', 'Completed')";
    $stmt_c = $conn->prepare($class_query);
    $stmt_c->bind_param("s", $level);
    $stmt_c->execute();
    $class_res = $stmt_c->get_result();
    
    while($row = $class_res->fetch_assoc()) {
        $events[] = [
            'id'    => $row['Class_ID'],
            'title' => "[" . $level . "] " . $name . ": " . $row['Class_Name'],
            'start' => $row['Date'] . 'T' . $row['start_time'],
            'end'   => $row['Date'] . 'T' . $row['end_time'],
            'backgroundColor' => (strtolower($level) == 'advanced' ? '#4f46e5' : '#10b981'),
            'borderColor' => 'transparent',
            'textColor' => '#ffffff'
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $text['schedule']; ?></title>
    <link rel="stylesheet" href="../main.css">
    <link rel="stylesheet" href="user.css">
    
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@fullcalendar/core@6.1.10/locales-all.global.min.js"></script>
    
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet" />
    <style>        
        .calendar-main-wrapper { 
            width: 96% !important; 
            max-width: 1600px !important; 
            margin: 80px auto 20px auto !important; 
            position: relative;
            z-index: 1;
        }

        .calendar-card {
            width: 100%;
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            box-sizing: border-box;
        }

        #calendar { width: 100%; }

        .fc { font-family: inherit; }

        .fc-toolbar-title {
            font-size: 1.4rem !important;
            font-weight: bold;
            color: #333;
            text-transform: capitalize;
        }

        .fc-button-primary {
            background-color: #28a745 !important;
            border-color: #28a745 !important;
        }
        .fc-button-primary:hover { background-color: #218838 !important; }

        .fc-event {
            cursor: pointer;
            padding: 2px 5px;
            border-radius: 4px;
            font-size: 0.85rem;
        }

        .fc .fc-timegrid-slot { height: 3.5em !important; }
        .fc .fc-daygrid-day-frame { min-height: 100px; }

        .legend {
            margin-top: 20px;
            display: flex;
            gap: 20px;
            padding: 15px;
            border-top: 1px solid #eee;
            flex-wrap: wrap;
        }

        .fc-event-title { font-weight: 600; padding: 2px; }

        /* ── Mobile ── */
        @media (max-width: 768px) {
            .calendar-main-wrapper {
                width: 100% !important;
                margin: 12px auto !important;
                padding: 0 12px;
                box-sizing: border-box;
            }

            .calendar-card {
                padding: 12px;
                border-radius: 12px;
            }

            /* Smaller toolbar buttons */
            .fc-button {
                padding: 4px 8px !important;
                font-size: 0.78rem !important;
            }

            .fc-toolbar-title {
                font-size: 1rem !important;
            }

            /* Toolbar wraps on small screens */
            .fc-toolbar {
                flex-wrap: wrap;
                gap: 6px;
            }

            .fc .fc-timegrid-slot { height: 3em !important; }

            /* Smaller event text */
            .fc-event { font-size: 0.75rem; }
            .fc-event-title { font-size: 0.75rem; padding: 1px; }

            .legend {
                gap: 12px;
                padding: 12px 0 4px;
                font-size: 0.85rem;
                display: none;
            }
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
            <h1><?php echo $text['schedule']; ?></h1>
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


<div class="calendar-main-wrapper">
    <div class="calendar-card">
        <div id="calendar"></div>
        
        <div class="legend">
            <div class="legend-item">
                <span style="background: #10b981; width:12px; height:12px; border-radius:50%; display:inline-block; margin-right:5px;"></span> <?php echo $text['beginner']; ?>
            </div>
            <div class="legend-item">
                <span style="background: #4f46e5; width:12px; height:12px; border-radius:50%; display:inline-block; margin-right:5px;"></span> <?php echo $text['advanced']; ?>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var calendarEl = document.getElementById('calendar');
    
    // Map system language config to FullCalendar's supported locale codes
    var userLang = '<?php echo $lang; ?>';
    var fcLocale = 'en'; 
    
    if (userLang === 'cn') {
        fcLocale = 'zh-cn';
    } else if (userLang === 'ms') {
        fcLocale = 'ms';
    } else {
        fcLocale = 'en';
    }

    var calendar = new FullCalendar.Calendar(calendarEl, {
        locale: fcLocale, 
        initialView: window.innerWidth <= 768 ? 'listWeek' : 'timeGridWeek',
        contentHeight: 'auto', 
        expandRows: true,
        handleWindowResize: true,
        allDaySlot: false,
        slotMinTime: '19:00:00', 
        slotMaxTime: '23:00:00', 
        slotDuration: '00:30:00',
        headerToolbar: window.innerWidth <= 768 ? {
            left: 'prev,next',
            center: 'title',
            right: 'today'
        } : {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,listWeek'
        },
        events: <?php echo json_encode($events); ?>,
        eventDisplay: 'block',
        eventTimeFormat: { 
            hour: 'numeric',
            minute: '2-digit',
            meridiem: 'short'
        },
        eventDidMount: function(info) {
            info.el.style.border = 'none';
        },
        eventClick: function(info) {
            window.location.href = 'class_detail.php?id=' + info.event.id;
        },
    });
    calendar.render();
});

function changeLang(lang) { 
    const urlParams = new URLSearchParams(window.location.search);
    urlParams.set('lang', lang);
    const url = new URL(window.location.href); url.searchParams.set('lang', lang); window.location.href = url.toString();
}

function w3_open() { document.getElementById("mySidebar").classList.add("active"); }
function w3_close() { document.getElementById("mySidebar").classList.remove("active"); }
</script>

</body>
</html>