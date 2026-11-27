<?php
function runCommand($command) {
    $output = shell_exec($command . " 2>&1");
    if ($output === null) {
        throw new Exception("Failed to execute command: $command");
    }
    return $output;
}

function setupVirtualEnvironment() {
    $venvPath = __DIR__ . '/venv';
    $requirementsFile = __DIR__ . '/requirements.txt';

    if (!file_exists($venvPath)) {
        echo "Creating virtual environment...\n";
        runCommand("python3 -m venv $venvPath");
    }

    $activateScript = $venvPath . '/bin/activate';
    if (!file_exists($activateScript)) {
        throw new Exception("Failed to create virtual environment.");
    }

    $pipPath = $venvPath . '/bin/pip';

    echo "Upgrading pip...\n";
    runCommand("$pipPath install --upgrade pip");

    echo "Installing required packages...\n";
    $packages = [
        'torch==1.9.0',
        'torchvision==0.10.0',
        'Pillow==8.3.1',
        'face_recognition==1.3.0',
        'numpy==1.21.1',
        'dlib==19.22.0'
    ];

    file_put_contents($requirementsFile, implode("\n", $packages));
    runCommand("$pipPath install -r $requirementsFile");

    echo "Environment setup complete.\n";
}

function checkEnvironment() {
    $venvPath = __DIR__ . '/venv';
    $pythonPath = $venvPath . '/bin/python';

    if (!file_exists($pythonPath)) {
        echo "Virtual environment not found. Setting up...\n";
        setupVirtualEnvironment();
    } else {
        echo "Checking installed packages...\n";
        $installedPackages = runCommand("$pythonPath -m pip list");
        $requiredPackages = ['torch', 'torchvision', 'Pillow', 'face_recognition', 'numpy', 'dlib'];
        $missingPackages = [];

        foreach ($requiredPackages as $package) {
            if (strpos($installedPackages, $package) === false) {
                $missingPackages[] = $package;
            }
        }

        if (!empty($missingPackages)) {
            echo "Missing packages found. Installing...\n";
            $pipPath = $venvPath . '/bin/pip';
            runCommand("$pipPath install " . implode(' ', $missingPackages));
        } else {
            echo "All required packages are installed.\n";
        }
    }
}

try {
    checkEnvironment();
    echo "Environment check completed successfully.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
