<?php
session_start();

// Set your secret key here
$secret_key = "your_secret_key_here";

// Function to get all images for a specific phone number
function getImagesForPhone($phone) {
    $images = [];
    $uploads_dir = 'uploads';
    $date_folders = glob($uploads_dir . '/*', GLOB_ONLYDIR);
    
    foreach ($date_folders as $date_folder) {
        $phone_folder = $date_folder . '/' . $phone;
        if (is_dir($phone_folder)) {
            $date = basename($date_folder);
            $event_images = glob($phone_folder . '/image_*.jpg');
            foreach ($event_images as $index => $image) {
                $images[] = [
                    'path' => $image,
                    'date' => $date,
                    'index' => $index
                ];
            }
        }
    }
    
    return $images;
}

// Function to organize and zip images
function organizeAndZipImages() {
    $uploads_dir = 'uploads';
    $output_dir = 'organized_images';
    $zip = new ZipArchive();
    $zip_filename = 'organized_images_' . date('YmdHis') . '.zip';
    
    if ($zip->open($zip_filename, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== TRUE) {
        return false;
    }
    
    $date_folders = glob($uploads_dir . '/*', GLOB_ONLYDIR);
    $unique_phones = [];
    
    foreach ($date_folders as $date_folder) {
        $phone_folders = glob($date_folder . '/*', GLOB_ONLYDIR);
        $unique_phones = array_merge($unique_phones, array_map('basename', $phone_folders));
    }
    $unique_phones = array_unique($unique_phones);
    
    foreach ($unique_phones as $phone) {
        $images = getImagesForPhone($phone);
        $event_counter = 0;
        $date_tracker = '';
        
        foreach ($images as $image) {
            if ($date_tracker != $image['date']) {
                $event_counter = 0;
                $date_tracker = $image['date'];
            }
            
            $new_filename = $phone . '_event' . $event_counter . '_image' . $image['index'] . '.jpg';
            $zip->addFile($image['path'], $output_dir . '/' . $phone . '/' . $new_filename);
            
            $event_counter++;
        }
    }
    
    $zip->close();
    return $zip_filename;
}

// Check if key is correct
if (isset($_POST['key'])) {
    if ($_POST['key'] === $secret_key) {
        $_SESSION['authenticated'] = true;
    } else {
        $error = "Invalid key. Please try again.";
    }
}

// Generate and output ZIP if authenticated
if (isset($_GET['download']) && isset($_SESSION['authenticated']) && $_SESSION['authenticated']) {
    $zip_file = organizeAndZipImages();
    if ($zip_file && file_exists($zip_file) && filesize($zip_file) > 0) {
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . basename($zip_file) . '"');
        header('Content-Length: ' . filesize($zip_file));
        readfile($zip_file);
        unlink($zip_file); // Delete the temporary zip file
        exit;
    } else {
        $error = "Failed to create ZIP file or ZIP file is empty.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TalksIndia Image Organizer</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        form {
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <h1>TalksIndia Image Organizer</h1>
    
    <?php if (isset($error)): ?>
        <p style="color: red;"><?php echo $error; ?></p>
    <?php endif; ?>

    <?php if (!isset($_SESSION['authenticated']) || !$_SESSION['authenticated']): ?>
        <form method="post">
            <label for="key">Enter secret key:</label>
            <input type="password" name="key" id="key" required>
            <button type="submit">Submit</button>
        </form>
    <?php else: ?>
        <p>
            <a href="?download=1">Download Organized Images ZIP</a>
        </p>
    <?php endif; ?>
</body>
</html>
