<?php
header('Content-Type: application/json');

require_once __DIR__ . '/db_sanity_check.php';
performSanityCheck();

$db = new SQLite3(__DIR__ . '/face_capture.db');

function saveImage($imageData, $phone, $index) {
    $image = base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $imageData));
    $uploadDir = 'uploads/' . date('Y-m-d') . '/' . $phone . '/';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    $filename = $uploadDir . "image_{$index}.jpg";
    file_put_contents($filename, $image);
    return $filename;
}

function isRegistrationOpen() {
    $today = date('d/m/Y');
    $dates = array_map('trim', file('program_dates.csv'));
    return in_array($today, $dates);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isRegistrationOpen()) {
        echo json_encode(['success' => false, 'message' => 'Registration is not open today.']);
        exit;
    }

    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
    $userUID = isset($_POST['userUID']) ? trim($_POST['userUID']) : '';
    $date = date('Y-m-d');

    if (empty($name) || empty($phone) || empty($userUID)) {
        echo json_encode(['success' => false, 'message' => 'Name, phone number, and user UID are required.']);
        exit;
    }

    // Check if entry already exists for today
    $stmt = $db->prepare("SELECT id FROM face_data WHERE phone = :phone AND capture_date = :date");
    $stmt->bindValue(':phone', $phone, SQLITE3_TEXT);
    $stmt->bindValue(':date', $date, SQLITE3_TEXT);
    $result = $stmt->execute();

    if ($result->fetchArray()) {
        echo json_encode(['success' => false, 'message' => 'You have already registered today. Please try again tomorrow.']);
        exit;
    }

    $imagePaths = [];
    for ($i = 0; $i < 5; $i++) {
        if (isset($_POST["image$i"])) {
            $imagePaths[] = saveImage($_POST["image$i"], $phone, $i);
        }
    }

    if (count($imagePaths) < 5) {
        echo json_encode(['success' => false, 'message' => 'Not enough valid images. Please try again.']);
        exit;
    }

    $stmt = $db->prepare("INSERT INTO face_data (name, phone, user_uid, capture_date, image_paths) VALUES (:name, :phone, :user_uid, :date, :paths)");
    $stmt->bindValue(':name', $name, SQLITE3_TEXT);
    $stmt->bindValue(':phone', $phone, SQLITE3_TEXT);
    $stmt->bindValue(':user_uid', $userUID, SQLITE3_TEXT);
    $stmt->bindValue(':date', $date, SQLITE3_TEXT);
    $stmt->bindValue(':paths', json_encode($imagePaths), SQLITE3_TEXT);

    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => "You have successfully registered, $name. Thank you for participating in Talks India!"]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error saving data: ' . $db->lastErrorMsg()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}

$db->close();
?>
