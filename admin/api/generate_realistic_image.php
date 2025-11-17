<?php
/**
 * Generate Realistic AI Images using Stable Diffusion API
 * Creates professional, realistic business images with people
 * Endpoint: /admin/api/generate_realistic_image.php
 */

error_reporting(E_ALL);
ini_set('display_errors', 0);

require_once __DIR__ . '/../../config/config.php';
requireLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$serviceId = (int)($_POST['service_id'] ?? 0);
$serviceTitle = sanitize($_POST['service_title'] ?? '');
$serviceSummary = sanitize($_POST['service_summary'] ?? '');

if (!$serviceId || !$serviceTitle) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing required parameters']);
    exit;
}

try {
    // Get database connection
    $database = new Database();
    $db = $database->getConnection();

    // Verify service exists
    $stmt = $db->prepare("SELECT id FROM services WHERE id = ?");
    $stmt->execute([$serviceId]);
    $service = $stmt->fetch();

    if (!$service) {
        http_response_code(404);
        echo json_encode(['error' => 'Service not found']);
        exit;
    }

    // Get Stable Diffusion API key from settings
    $stmt = $db->prepare("SELECT setting_value FROM settings WHERE setting_key = 'stable_diffusion_key'");
    $stmt->execute();
    $result = $stmt->fetch();
    $apiKey = $result['setting_value'] ?? '';

    if (empty($apiKey)) {
        http_response_code(500);
        echo json_encode(['error' => 'Stable Diffusion API key not configured. Go to Admin Settings to add it.']);
        exit;
    }

    // Verify upload directory exists and is writable
    if (!is_dir(SERVICE_UPLOAD)) {
        if (!@mkdir(SERVICE_UPLOAD, 0755, true)) {
            http_response_code(500);
            echo json_encode(['error' => 'Cannot create uploads/services/ directory']);
            exit;
        }
    }
    
    if (!is_writable(SERVICE_UPLOAD)) {
        http_response_code(500);
        echo json_encode(['error' => 'uploads/services/ directory is not writable. Check permissions.']);
        exit;
    }

    // Create realistic image prompt
    $prompt = "Professional business photo for {$serviceTitle} service. ";
    if (!empty($serviceSummary)) {
        $prompt .= "Details: {$serviceSummary}. ";
    }
    $prompt .= "High quality, professional, realistic, modern business setting, people working, clean composition, well-lit, 4K quality, professional photography, business environment, modern office or workplace, professional attire, focused and productive atmosphere. Landscape format. No text or watermarks.";

    // Call Stable Diffusion API
    $url = "https://api.stability.ai/v1/generation/stable-diffusion-xl-1024-v1-0/text-to-image";
    
    $payload = [
        'text_prompts' => [
            [
                'text' => $prompt,
                'weight' => 1
            ]
        ],
        'cfg_scale' => 7,
        'height' => 600,
        'width' => 1200,
        'samples' => 1,
        'steps' => 30
    ];

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 120,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey,
            'Accept: application/json'
        ],
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_SSL_VERIFYPEER => true
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($curlError) {
        error_log("Stable Diffusion API cURL Error: " . $curlError);
        http_response_code(500);
        echo json_encode(['error' => 'Network error: ' . $curlError]);
        exit;
    }

    if ($httpCode !== 200) {
        error_log("Stable Diffusion API Error: HTTP $httpCode - $response");
        $errorData = @json_decode($response, true);
        $errorMsg = $errorData['message'] ?? ($errorData['error'] ?? 'Unknown error');
        http_response_code(500);
        echo json_encode(['error' => 'Image generation error: ' . $errorMsg . ' (HTTP ' . $httpCode . ')']);
        exit;
    }

    $data = @json_decode($response, true);
    
    if (!isset($data['artifacts'][0]['base64'])) {
        error_log("Invalid Stable Diffusion response: " . $response);
        http_response_code(500);
        echo json_encode(['error' => 'Invalid response from image generation API']);
        exit;
    }

    // Decode base64 image
    $imageData = base64_decode($data['artifacts'][0]['base64']);
    
    if (!$imageData) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to decode generated image']);
        exit;
    }

    // Generate unique filename
    $imageFileName = 'service_' . $serviceId . '_' . time() . '.jpg';
    $imagePath = SERVICE_UPLOAD . $imageFileName;
    
    // Save image
    $saveResult = @file_put_contents($imagePath, $imageData);
    
    if (!$saveResult) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to save image. Check directory permissions.']);
        exit;
    }
    
    // Verify file was created
    if (!file_exists($imagePath)) {
        http_response_code(500);
        echo json_encode(['error' => 'Image file was not created. Check disk space and permissions.']);
        exit;
    }
    
    // Update database
    $stmt = $db->prepare("UPDATE services SET image = ?, image_prompt = ?, image_generated_at = NOW() WHERE id = ?");
    $stmt->execute(['uploads/services/' . $imageFileName, $prompt, $serviceId]);

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'Realistic image generated successfully',
        'image_path' => 'uploads/services/' . $imageFileName,
        'prompt_used' => $prompt
    ]);
    exit;

} catch (Exception $e) {
    error_log("Realistic Image Generation Error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    http_response_code(500);
    echo json_encode(['error' => 'An error occurred: ' . $e->getMessage()]);
    exit;
}
?>
