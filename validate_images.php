<?php
header('Content-Type: application/json');

require_once __DIR__ . '/setup_environment.php';

function runPythonScript($image, $expected_phone = null) {
    $scriptPath = __DIR__ . "/face_recognition_script.py";
    $input_data = [
        'image' => $image,
        'expected_phone' => $expected_phone
    ];
    $encodedData = base64_encode(json_encode($input_data));
    $command = "python3 " . escapeshellarg($scriptPath) . " " . escapeshellarg($encodedData) . " 2>&1";
    
    error_log("Running Python command: " . $command);
    
    $output = [];
    $returnVar = -1;
    exec($command, $output, $returnVar);
    
    $fullOutput = implode("\n", $output);
    error_log("Python script return value: " . $returnVar);
    error_log("Raw Python script output: " . $fullOutput);
    
    if ($returnVar !== 0) {
        error_log("Python script execution failed with return value: " . $returnVar);
        throw new Exception("Failed to execute Python script. Return value: " . $returnVar);
    }
    
    $jsonOutput = end($output);  // Get the last line of output, which should be our JSON
    
    $result = json_decode($jsonOutput, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        error_log("Failed to parse JSON: " . json_last_error_msg());
        error_log("JSON that failed to parse: " . $jsonOutput);
        error_log("Full script output: " . $fullOutput);
        throw new Exception("Failed to parse Python script output: " . json_last_error_msg());
    }
    
    return $result;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        checkEnvironment();
        
        $image = $_POST["image"] ?? null;
        $expected_phone = $_POST["phone"] ?? null;

        if (!$image) {
            echo json_encode(['success' => false, 'message' => 'No image provided.']);
            exit;
        }

        $result = runPythonScript($image, $expected_phone);

        if ($result['success']) {
            echo json_encode([
                'success' => true,
                'phone' => $result['phone'],
                'confidence' => $result['confidence']
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => $result['message'],
                'predicted_phone' => $result['predicted_phone'] ?? null,
                'confidence' => $result['confidence'] ?? null
            ]);
        }
    } catch (Exception $exception) {
        error_log("Face recognition process failed: " . $exception->getMessage());
        echo json_encode(['success' => false, 'message' => 'Face recognition process failed: ' . $exception->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}
?>
