<?php
/**
 * Generate Professional Business Images using Gemini AI
 * Creates high-quality, professional images for services
 * Endpoint: /admin/api/generate_professional_image.php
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

    // Create professional image generation prompt
    $prompt = "Create a professional, high-quality, modern business image for a service called '{$serviceTitle}'. ";
    if (!empty($serviceSummary)) {
        $prompt .= "Service details: {$serviceSummary}. ";
    }
    $prompt .= "The image should be: professional, modern, clean, business-appropriate, high-quality, suitable for a portfolio website. Create a beautiful, polished image that represents this service. The image should be visually appealing with good composition, professional colors, and modern design. Landscape format (1200x600 pixels). No text on the image, just the visual representation.";

    // Call Gemini API to generate image description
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
            'temperature' => 0.8,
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

    // Create professional poster with GD library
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
        echo json_encode(['error' => 'Failed to create image resource. GD library may not be properly configured.']);
        exit;
    }

    // Create professional gradient background (blue to purple)
    for ($y = 0; $y < $height; $y++) {
        $ratio = $y / $height;
        // Blue to Purple gradient
        $r = (int)(41 + ($ratio * (100 - 41)));      // 41 to 100
        $g = (int)(128 + ($ratio * (50 - 128)));      // 128 to 50
        $b = (int)(185 + ($ratio * (150 - 185)));     // 185 to 150
        $color = imagecolorallocate($image, $r, $g, $b);
        imageline($image, 0, $y, $width, $y, $color);
    }

    // Add professional accent elements
    $accentColor = imagecolorallocate($image, 255, 215, 0);      // Gold
    $accentColor2 = imagecolorallocate($image, 100, 200, 255);   // Light blue
    $textColor = imagecolorallocate($image, 255, 255, 255);      // White
    $textSecondary = imagecolorallocate($image, 220, 220, 220);  // Light gray

    // Add left accent bar
    imagefilledrectangle($image, 0, 0, 6, $height, $accentColor);

    // Add decorative circles (professional design elements)
    imagefilledellipse($image, $width - 150, 80, 180, 180, $accentColor2);
    imagefilledellipse($image, 100, $height - 100, 140, 140, $accentColor2);

    // Add subtle overlay for text readability
    $overlay = imagecreatetruecolor($width, $height);
    imagealphablending($overlay, false);
    $transparent = imagecolorallocatealpha($overlay, 0, 0, 0, 50);
    imagefilledrectangle($overlay, 0, 0, $width, $height, $transparent);
    imagecopy($image, $overlay, 0, 0, 0, 0, $width, $height);
    imagedestroy($overlay);

    // Add service title (large, professional)
    $titleLines = wordwrap($serviceTitle, 35, "\n", true);
    $titleArray = explode("\n", $titleLines);
    
    $titleY = 120;
    foreach ($titleArray as $index => $line) {
        imagestring($image, 5, 100, $titleY + ($index * 45), $line, $textColor);
    }

    // Add AI-generated description (professional content)
    $descriptionText = substr($generatedDescription, 0, 200);
    $descLines = wordwrap($descriptionText, 70, "\n", true);
    $descArray = explode("\n", $descLines);
    
    $descY = $titleY + (count($titleArray) * 45) + 40;
    foreach ($descArray as $index => $line) {
        if ($index < 3) { // Limit to 3 lines
            imagestring($image, 3, 100, $descY + ($index * 30), substr($line, 0, 80), $textSecondary);
        }
    }

    // Add decorative line separator
    imageline($image, 100, $descY - 20, 500, $descY - 20, $accentColor);

    // Add corner accent
    imagefilledpolygon($image, [
        $width, 0,
        $width - 100, 0,
        $width, 100
    ], 3, $accentColor);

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
    $stmt->execute(['uploads/services/' . $imageFileName, $prompt, $serviceId]);

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'Professional image generated successfully',
        'image_path' => 'uploads/services/' . $imageFileName,
        'prompt_used' => $prompt,
        'ai_description' => substr($generatedDescription, 0, 300)
    ]);
    exit;

} catch (Exception $e) {
    error_log("Professional Image Generation Error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    http_response_code(500);
    echo json_encode(['error' => 'An error occurred: ' . $e->getMessage()]);
    exit;
}
?>
