<?php
$db = new SQLite3('face_capture.db');

// Add user_uid column if it doesn't exist
$db->exec("ALTER TABLE face_data ADD COLUMN user_uid TEXT");

// Generate and update UIDs for existing users
$result = $db->query("SELECT id FROM face_data WHERE user_uid IS NULL OR user_uid = ''");
while ($row = $result->fetchArray()) {
    $uid = 'UID_' . bin2hex(random_bytes(8));
    $stmt = $db->prepare("UPDATE face_data SET user_uid = :uid WHERE id = :id");
    $stmt->bindValue(':uid', $uid, SQLITE3_TEXT);
    $stmt->bindValue(':id', $row['id'], SQLITE3_INTEGER);
    $stmt->execute();
}

echo "Database updated successfully.\n";
$db->close();
?>
