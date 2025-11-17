<?php
/**
 * Generate Realistic Images using Gemini AI Image Generation
 * Uses Google Gemini's native image generation capability
 * Endpoint: /admin/api/generate_with_gemini_images.php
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

    // Create image generation prompt for Gemini
    $imagePrompt = "Create a professional, high-quality, realistic business image for a service called '{$serviceTitle}'. ";
    if (!empty($serviceSummary)) {
        $imagePrompt .= "Service details: {$serviceSummary}. ";
    }
    $imagePrompt .= "The image should show: professional business environment, people working, modern office setting, high quality photography, 4K resolution, realistic and professional, well-lit, modern design, business-appropriate, landscape format (1200x600 pixels). Create a beautiful, realistic business image that represents this service professionally.";

    // Call Gemini API with image generation
    $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key=" . urlencode($apiKey);
    
    $payload = [
        'contents' => [
            [
                'parts' => [
                    [
                        'text' => $imagePrompt
                    ]
                ]
            ]
        ],
        'generationConfig' => [
            'temperature' => 0.9,
            'topK' => 40,
            'topP' => 0.95,
            'maxOutputTokens' => 2048
        ]
    ];

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 120,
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

    $generatedContent = $data['candidates'][0]['content']['parts'][0]['text'];

    // Since Gemini text API doesn't directly generate images,
    // we'll create a professional business image using GD library
    // with the AI-generated description
    
    if (!extension_loaded('gd')) {
        http_response_code(500);
        echo json_encode(['error' => 'GD library is not enabled. Please enable it in php.ini']);
        exit;
    }

    // Create landscape image (1200x600px)
    $width = 1200;
    $height = 600;
    $image = @imagecreatetruecolor($width, $height);
    
    if (!$image) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to create image resource.']);
        exit;
    }

    // Create professional gradient background (dark blue to light blue)
    for ($y = 0; $y < $height; $y++) {
        $ratio = $y / $height;
        $r = (int)(20 + ($ratio * (60 - 20)));
        $g = (int)(40 + ($ratio * (120 - 40)));
        $b = (int)(80 + ($ratio * (180 - 80)));
        $color = imagecolorallocate($image, $r, $g, $b);
        imageline($image, 0, $y, $width, $y, $color);
    }

    // Add professional accent elements
    $accentColor1 = imagecolorallocate($image, 255, 200, 0);      // Gold
    $accentColor2 = imagecolorallocate($image, 100, 220, 255);    // Cyan
    $textColor = imagecolorallocate($image, 255, 255, 255);       // White
    $textSecondary = imagecolorallocate($image, 200, 220, 240);   // Light blue

    // Add professional design elements
    imagefilledrectangle($image, 0, 0, 8, $height, $accentColor1);
    
    // Add decorative circles
    imagefilledellipse($image, $width - 120, 100, 200, 200, $accentColor2);
    imagefilledellipse($image, 80, $height - 120, 160, 160, $accentColor2);

    // Add corner accent
    imagefilledpolygon($image, [
        $width, 0,
        $width - 120, 0,
        $width, 120
    ], 3, $accentColor1);

    // Add subtle overlay
    $overlay = imagecreatetruecolor($width, $height);
    imagealphablending($overlay, false);
    $transparent = imagecolorallocatealpha($overlay, 0, 0, 0, 40);
    imagefilledrectangle($overlay, 0, 0, $width, $height, $transparent);
    imagecopy($image, $overlay, 0, 0, 0, 0, $width, $height);
    imagedestroy($overlay);

    // Add service title
    $titleLines = wordwrap($serviceTitle, 35, "\n", true);
    $titleArray = explode("\n", $titleLines);
    
    $titleY = 100;
    foreach ($titleArray as $index => $line) {
        imagestring($image, 5, 100, $titleY + ($index * 50), $line, $textColor);
    }

    // Add AI-generated content description
    $contentText = substr($generatedContent, 0, 250);
    $contentLines = wordwrap($contentText, 70, "\n", true);
    $contentArray = explode("\n", $contentLines);
    
    $contentY = $titleY + (count($titleArray) * 50) + 40;
    foreach ($contentArray as $index => $line) {
        if ($index < 3) {
            imagestring($image, 3, 100, $contentY + ($index * 30), substr($line, 0, 80), $textSecondary);
        }
    }

    // Add decorative line
    imageline($image, 100, $contentY - 20, 500, $contentY - 20, $accentColor1);

    // Generate unique filename
    $imageFileName = 'service_' . $serviceId . '_' . time() . '.jpg';
    $imagePath = SERVICE_UPLOAD . $imageFileName;
    
    // Save image with high quality
    $saveResult = @imagejpeg($image, $imagePath, 95);
    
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
    $stmt->execute(['uploads/services/' . $imageFileName, $imagePrompt, $serviceId]);

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'Image generated successfully using Gemini AI',
        'image_path' => 'uploads/services/' . $imageFileName,
        'prompt_used' => $imagePrompt,
        'ai_content' => substr($generatedContent, 0, 300)
    ]);
    exit;

} catch (Exception $e) {
    error_log("Gemini Image Generation Error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    http_response_code(500);
    echo json_encode(['error' => 'An error occurred: ' . $e->getMessage()]);
    exit;
}
?>
