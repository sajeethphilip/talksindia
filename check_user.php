<?php
$db = new SQLite3('face_capture.db');

if (isset($_GET['phone'])) {
    $phone = $_GET['phone'];
    $stmt = $db->prepare("SELECT name FROM face_data WHERE phone = :phone ORDER BY capture_date DESC LIMIT 1");
    $stmt->bindValue(':phone', $phone, SQLITE3_TEXT);
    $result = $stmt->execute();
    $row = $result->fetchArray(SQLITE3_ASSOC);

    if ($row) {
        echo json_encode(['exists' => true, 'name' => $row['name']]);
    } else {
        echo json_encode(['exists' => false]);
    }
} else {
    echo json_encode(['error' => 'No phone number provided']);
}

$db->close();
?>
