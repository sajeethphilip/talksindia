<?php
session_start();

// Set your secret key here
$secret_key = "your_secret_key_here";

// Function to get program dates
function getProgramDates() {
    $dates = file('program_dates.csv', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    return array_map('trim', $dates);
}

// Function to generate CSV for a specific date
function generateCSV($date) {
    $db = new SQLite3('face_capture.db');
    
    // Convert date format from dd/mm/yyyy to yyyy-mm-dd for SQLite
    $date_parts = explode('/', $date);
    $sqlite_date = $date_parts[2] . '-' . $date_parts[1] . '-' . $date_parts[0];
    
    $stmt = $db->prepare("SELECT name, phone FROM face_data WHERE date(capture_date) = :date ORDER BY name");
    $stmt->bindValue(':date', $sqlite_date, SQLITE3_TEXT);
    $result = $stmt->execute();

    $csv = "Name,Phone Number\n";
    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $csv .= "{$row['name']},{$row['phone']}\n";
    }

    $db->close();
    return $csv;
}

// Check if a date is selected and the key is correct
if (isset($_POST['date']) && isset($_POST['key'])) {
    if ($_POST['key'] === $secret_key) {
        $_SESSION['authenticated'] = true;
        $_SESSION['selected_date'] = $_POST['date'];
    } else {
        $error = "Invalid key. Please try again.";
    }
}

// Generate and output CSV if authenticated
if (isset($_GET['download']) && isset($_SESSION['authenticated']) && $_SESSION['authenticated']) {
    $date = $_SESSION['selected_date'];
    $csv = generateCSV($date);
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="attendance_' . $date . '.csv"');
    echo $csv;
    exit;
}

$program_dates = getProgramDates();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TalksIndia Attendance Register</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        .calendar {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 5px;
        }
        .calendar div {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: center;
        }
        .program-date {
            background-color: #e0f7fa;
            cursor: pointer;
        }
        .selected-date {
            background-color: #4fc3f7;
        }
        form {
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <h1>TalksIndia Attendance Register</h1>
    
    <div class="calendar">
        <?php
        $current_month = date('n');
        $current_year = date('Y');
        $first_day = mktime(0,0,0,$current_month,1,$current_year);
        $days_in_month = date('t', $first_day);
        $day_of_week = date('w', $first_day);

        for ($i = 0; $i < $day_of_week; $i++) {
            echo "<div></div>";
        }

        for ($day = 1; $day <= $days_in_month; $day++) {
            $date = sprintf("%02d/%02d/%04d", $day, $current_month, $current_year);
            $class = in_array($date, $program_dates) ? 'program-date' : '';
            if (isset($_SESSION['selected_date']) && $_SESSION['selected_date'] === $date) {
                $class .= ' selected-date';
            }
            echo "<div class='$class' data-date='$date'>$day</div>";
        }
        ?>
    </div>

    <?php if (isset($error)): ?>
        <p style="color: red;"><?php echo $error; ?></p>
    <?php endif; ?>

    <form id="keyForm" method="post" style="display: none;">
        <input type="hidden" name="date" id="selectedDate">
        <label for="key">Enter secret key:</label>
        <input type="password" name="key" id="key" required>
        <button type="submit">Submit</button>
    </form>

    <?php if (isset($_SESSION['authenticated']) && $_SESSION['authenticated']): ?>
        <p>
            <a href="?download=1">Download Attendance for <?php echo $_SESSION['selected_date']; ?></a>
        </p>
    <?php endif; ?>

    <script>
        document.querySelectorAll('.program-date').forEach(el => {
            el.addEventListener('click', function() {
                document.getElementById('selectedDate').value = this.dataset.date;
                document.getElementById('keyForm').style.display = 'block';
            });
        });
    </script>
</body>
</html>
