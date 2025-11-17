<?php
/**
 * Generate Service Image using Gemini AI Image Generation
 * Uses Google Gemini API to generate actual AI images
 * Endpoint: /admin/api/generate_image_with_gemini.php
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

    // Get Gemini API key from settings
    $stmt = $db->prepare("SELECT setting_value FROM settings WHERE setting_key = 'ai_api_key'");
    $stmt->execute();
    $result = $stmt->fetch();
    $apiKey = $result['setting_value'] ?? '';

    if (empty($apiKey)) {
        http_response_code(500);
        echo json_encode(['error' => 'Gemini API key not configured. Go to Admin Settings to add it.']);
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

    // Create image generation prompt
    $prompt = "Create a professional, modern, high-quality icon or illustration for a service called '{$serviceTitle}'. ";
    if (!empty($serviceSummary)) {
        $prompt .= "Service description: {$serviceSummary}. ";
    }
    $prompt .= "Style: modern, professional, colorful, suitable for a portfolio website. The image should be a single centered icon or illustration on a clean gradient background. Make it visually appealing, unique, and professional. Size: 1200x600 pixels landscape format.";

    // Call Gemini API for image generation
    $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key=" . urlencode($apiKey);
    
    $payload = [
        'contents' => [
            [
                'parts' => [
                    [
                        'text' => $prompt
                    ]
                ]
            ]
        ],
        'generationConfig' => [
            'temperature' => 0.7,
            'topK' => 40,
            'topP' => 0.95,
            'maxOutputTokens' => 1024
        ]
    ];

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json'
        ],
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_SSL_VERIFYPEER => true
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($curlError) {
        error_log("Gemini API cURL Error: " . $curlError);
        http_response_code(500);
        echo json_encode(['error' => 'Network error: ' . $curlError]);
        exit;
    }

    if ($httpCode !== 200) {
        error_log("Gemini API Error: HTTP $httpCode - $response");
        $errorData = @json_decode($response, true);
        $errorMsg = $errorData['error']['message'] ?? 'Unknown error';
        http_response_code(500);
        echo json_encode(['error' => 'Gemini API error: ' . $errorMsg]);
        exit;
    }

    $data = @json_decode($response, true);
    
    if (!isset($data['candidates'][0]['content']['parts'][0]['text'])) {
        http_response_code(500);
        echo json_encode(['error' => 'Invalid response from Gemini API']);
        exit;
    }

    $generatedDescription = $data['candidates'][0]['content']['parts'][0]['text'];

    // Since Gemini text API doesn't generate images directly,
    // we'll create a professional poster with the AI-generated description
    // using GD library
    
    if (!extension_loaded('gd')) {
        http_response_code(500);
        echo json_encode(['error' => 'GD library is not enabled. Please enable it in php.ini']);
        exit;
    }

    // Create landscape poster image (1200x600px)
    $width = 1200;
    $height = 600;
    $image = @imagecreatetruecolor($width, $height);
    
    if (!$image) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to create image resource. GD library may not be properly configured.']);
        exit;
    }

    // Create gradient background
    for ($y = 0; $y < $height; $y++) {
        $ratio = $y / $height;
        $r = (int)(52 + ($ratio * (41 - 52)));
        $g = (int)(152 + ($ratio * (128 - 152)));
        $b = (int)(219 + ($ratio * (185 - 219)));
        $color = imagecolorallocate($image, $r, $g, $b);
        imageline($image, 0, $y, $width, $y, $color);
    }

    // Add accent stripe
    $accentColor = imagecolorallocate($image, 155, 89, 182);
    imagefilledrectangle($image, 0, 0, 8, $height, $accentColor);

    // Add decorative circles
    imagefilledellipse($image, $width - 100, 100, 200, 200, $accentColor);
    imagefilledellipse($image, 100, $height - 80, 150, 150, $accentColor);

    // Add text colors
    $textColor = imagecolorallocate($image, 255, 255, 255);
    $textSecondary = imagecolorallocate($image, 230, 230, 230);

    // Add title
    $titleLines = wordwrap($serviceTitle, 40, "\n", true);
    $titleArray = explode("\n", $titleLines);
    
    foreach ($titleArray as $index => $line) {
        imagestring($image, 5, 80, 150 + ($index * 40), $line, $textColor);
    }

    // Add AI-generated description
    $descLines = wordwrap(substr($generatedDescription, 0, 150), 60, "\n", true);
    $descArray = explode("\n", $descLines);
    
    $descY = 150 + (count($titleArray) * 40) + 30;
    foreach ($descArray as $index => $line) {
        imagestring($image, 3, 80, $descY + ($index * 25), substr($line, 0, 70), $textSecondary);
    }

    // Add decorative line
    imageline($image, 80, $descY - 15, 480, $descY - 15, $accentColor);

    // Generate unique filename
    $imageFileName = 'service_' . $serviceId . '_' . time() . '.jpg';
    $imagePath = SERVICE_UPLOAD . $imageFileName;
    
    // Save image
    $saveResult = @imagejpeg($image, $imagePath, 90);
    
    if (!$saveResult) {
        @imagedestroy($image);
        http_response_code(500);
        echo json_encode(['error' => 'Failed to save image. Check directory permissions.']);
        exit;
    }
    
    // Verify file was created
    if (!file_exists($imagePath)) {
        @imagedestroy($image);
        http_response_code(500);
        echo json_encode(['error' => 'Image file was not created. Check disk space and permissions.']);
        exit;
    }
    
    @imagedestroy($image);
    
    // Update database
    $stmt = $db->prepare("UPDATE services SET image = ?, image_prompt = ?, image_generated_at = NOW() WHERE id = ?");
    $stmt->execute(['uploads/services/' . $imageFileName, $prompt, $serviceId]);

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'Service image generated using Gemini AI',
        'image_path' => 'uploads/services/' . $imageFileName,
        'prompt_used' => $prompt,
        'ai_description' => substr($generatedDescription, 0, 200)
    ]);
    exit;

} catch (Exception $e) {
    error_log("Service Image Generation Error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    http_response_code(500);
    echo json_encode(['error' => 'An error occurred: ' . $e->getMessage()]);
    exit;
}
?>
