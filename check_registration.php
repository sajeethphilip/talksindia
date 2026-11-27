<?php
function isRegistrationOpen() {
    $today = date('d/m/Y');
    $dates = array_map('trim', file('program_dates.csv'));
    return in_array($today, $dates);
}

function getNextProgramDate() {
    $today = new DateTime();
    $dates = array_map('trim', file('program_dates.csv'));
    foreach ($dates as $date) {
        $programDate = DateTime::createFromFormat('d/m/Y', $date);
        if ($programDate > $today) {
            return $programDate->format('d/m/Y');
        }
    }
    return null;
}

if (isRegistrationOpen()) {
    echo json_encode(['available' => true, 'message' => 'Registration is open today. Please proceed with image capture.']);
} else {
    $nextDate = getNextProgramDate();
    $message = 'Sorry. TalksIndia is not having any program today. ';
    $message .= $nextDate ? "Next program is scheduled for $nextDate." : "No future programs are currently scheduled.";
    $message .= " Please try again on a program date.";
    echo json_encode(['available' => false, 'message' => $message]);
}
?>
