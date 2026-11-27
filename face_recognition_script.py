import sys
import json
import base64
import torch
import torch.nn as nn
from torchvision import transforms, models
from PIL import Image
import io
import logging
import traceback

# Set up logging
logging.basicConfig(level=logging.INFO, format='%(asctime)s - %(levelname)s - %(message)s')

class ImprovedFacePhoneNet(nn.Module):
    def __init__(self, num_classes):
        super(ImprovedFacePhoneNet, self).__init__()
        self.base_model = models.resnet50(weights=None)
        in_features = self.base_model.fc.in_features
        self.base_model.fc = nn.Identity()
        self.fc1 = nn.Linear(in_features, 1024)
        self.bn1 = nn.BatchNorm1d(1024)
        self.dropout = nn.Dropout(0.5)
        self.fc2 = nn.Linear(1024, num_classes)

    def forward(self, x):
        features = self.base_model(x)
        x = self.fc1(features)
        x = self.bn1(x)
        x = nn.ReLU()(x)
        x = self.dropout(x)
        output = self.fc2(x)
        return output

def predict_phone_number_from_image(image_data, model_path):
    # Determine the device to use
    device = torch.device('cpu')
    
    # Load the model
    checkpoint = torch.load(model_path, map_location=device)
    num_classes = len(checkpoint['phone_to_idx'])
    model = ImprovedFacePhoneNet(num_classes).to(device)
    model.load_state_dict(checkpoint['model_state_dict'])
    model.eval()

    # Get the mapping dictionaries
    phone_to_idx = checkpoint['phone_to_idx']
    idx_to_phone = checkpoint['idx_to_phone']

    # Set up the transformation
    transform = transforms.Compose([
        transforms.Resize((224, 224)),
        transforms.ToTensor(),
        transforms.Normalize(mean=[0.485, 0.456, 0.406], std=[0.229, 0.224, 0.225]),
    ])
    
    # Load and transform the image
    image = Image.open(io.BytesIO(image_data)).convert('RGB')
    image = transform(image).unsqueeze(0).to(device)
    
    # Make prediction
    with torch.no_grad():
        output = model(image)
        probabilities = torch.nn.functional.softmax(output, dim=1)
        _, predicted = output.max(1)
        predicted_idx = predicted.item()
    
    # Get the corresponding phone number and confidence
    predicted_phone = idx_to_phone[predicted_idx]
    confidence = probabilities[0][predicted_idx].item()
    
    return predicted_phone, confidence

def main(image_data, expected_phone=None):
    try:
        model_path = 'best_face_phone_model.pth'
        predicted_phone, confidence = predict_phone_number_from_image(base64.b64decode(image_data.split(',')[1]), model_path)

        if expected_phone and predicted_phone != expected_phone:
            return {
                'success': False,
                'message': 'Face does not match the provided phone number.',
                'predicted_phone': predicted_phone,
                'confidence': confidence
            }

        return {
            'success': True,
            'phone': predicted_phone,
            'confidence': confidence
        }
    except Exception as e:
        logging.error(f"Error in main function: {str(e)}")
        logging.error(traceback.format_exc())
        return {'success': False, 'message': f"Error in face recognition: {str(e)}"}

if __name__ == '__main__':
    try:
        logging.info("Script started")
        if len(sys.argv) < 2:
            logging.error("No input data provided")
            print(json.dumps({'success': False, 'message': "No input data provided"}))
            sys.exit(1)

        input_data = json.loads(base64.b64decode(sys.argv[1]).decode('utf-8'))
        logging.info(f"Input data decoded: {input_data.keys()}")

        image_data = input_data.get('image')
        expected_phone = input_data.get('expected_phone')

        if not image_data:
            logging.error("No image data provided")
            print(json.dumps({'success': False, 'message': "No image data provided"}))
            sys.exit(1)

        result = main(image_data, expected_phone)
        logging.info(f"Main function result: {result}")
        print(json.dumps(result))
    except Exception as e:
        logging.error(f"Unhandled exception: {str(e)}")
        logging.error(traceback.format_exc())
        print(json.dumps({'success': False, 'message': f"Unhandled exception: {str(e)}"}))
