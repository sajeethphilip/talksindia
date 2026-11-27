let capturedImages = [];

async function setupCamera() {
    const video = document.getElementById('video');
    const stream = await navigator.mediaDevices.getUserMedia({ 'video': true });
    video.srcObject = stream;
}

function captureImage() {
    const video = document.getElementById('video');
    const canvas = document.createElement('canvas');
    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    canvas.getContext('2d').drawImage(video, 0, 0);

    const image = canvas.toDataURL('image/jpeg');
    capturedImages.push(image);
    updateCapturedImages();

    if (capturedImages.length >= 5) {
        document.getElementById('capture').disabled = true;
    }
}

function updateCapturedImages() {
    const container = document.getElementById('captured-images');
    container.innerHTML = '';
    capturedImages.forEach((src, index) => {
        const img = document.createElement('img');
        img.src = src;
        img.width = 100;
        img.onclick = () => removeImage(index);
        container.appendChild(img);
    });
}

function removeImage(index) {
    capturedImages.splice(index, 1);
    updateCapturedImages();
    document.getElementById('capture').disabled = false;
}

async function checkRegistrationAvailability() {
    try {
        const response = await fetch('check_registration.php');
        const result = await response.json();
        if (result.available) {
            showMessage(result.message, 'info');
        } else {
            showMessage(result.message, 'error');
            document.getElementById('capture').disabled = true;
            document.getElementById('submit').disabled = true;
        }
    } catch (error) {
        showMessage('Error checking registration availability: ' + error.message, 'error');
    }
}

async function submitData() {
    const name = document.getElementById('name').value.trim();
    const phone = document.getElementById('phone').value.trim();
    if (capturedImages.length < 5 || !name || !phone) {
        showMessage('Please capture 5 images and fill in all fields.', 'error');
        return;
    }

    const data = new FormData();
    data.append('name', name);
    data.append('phone', phone);
    capturedImages.forEach((img, index) => {
        data.append(`image${index}`, img);
    });

    try {
        const response = await fetch('process_images.php', {
            method: 'POST',
            body: data
        });

        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }

        const result = await response.json();
        if (result.success) {
            showMessage(result.message, 'success');
            capturedImages = [];
            updateCapturedImages();
            document.getElementById('capture').disabled = false;
            document.getElementById('name').value = '';
            document.getElementById('phone').value = '';
        } else {
            showMessage(result.message, 'error');
        }
    } catch (error) {
        showMessage('Error: ' + error.message, 'error');
    }
}

function showMessage(message, type) {
    const messageDiv = document.getElementById('message');
    messageDiv.textContent = message;
    messageDiv.className = type;
}

async function checkExistingUser() {
    const phone = document.getElementById('phone').value.trim();
    if (phone) {
        try {
            const response = await fetch(`check_user.php?phone=${encodeURIComponent(phone)}`);
            const result = await response.json();
            if (result.exists) {
                document.getElementById('name').value = result.name;
                document.getElementById('welcome-message').textContent = `Hello, ${result.name}! Welcome back to the Talks India registration program. Would you like to register for today?`;
            } else {
                document.getElementById('welcome-message').textContent = '';
            }
        } catch (error) {
            console.error('Error checking existing user:', error);
        }
    }
}

document.addEventListener('DOMContentLoaded', () => {
    setupCamera();
    checkRegistrationAvailability();
    document.getElementById('capture').addEventListener('click', captureImage);
    document.getElementById('submit').addEventListener('click', submitData);
    document.getElementById('phone').addEventListener('blur', checkExistingUser);
});
