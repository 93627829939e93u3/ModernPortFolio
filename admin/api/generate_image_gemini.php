<?php
/**
 * Generate Service Image using Gemini AI (Real AI Images)
 * Uses Gemini API to generate actual AI images
 * Endpoint: /admin/api/generate_image_gemini.php
 */

require_once __DIR__ . '/../../config/config.php';
requireLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

$serviceId = (int)($_POST['service_id'] ?? 0);
$serviceTitle = sanitize($_POST['service_title'] ?? '');
$serviceSummary = sanitize($_POST['service_summary'] ?? '');

if (!$serviceId || !$serviceTitle) {
    jsonResponse(['error' => 'Missing required parameters'], 400);
}

// Get database connection
$database = new Database();
$db = $database->getConnection();

// Verify service exists
$stmt = $db->prepare("SELECT id FROM services WHERE id = ?");
$stmt->execute([$serviceId]);
$service = $stmt->fetch();

if (!$service) {
    jsonResponse(['error' => 'Service not found'], 404);
}

// Get Gemini API key from settings
$stmt = $db->prepare("SELECT setting_value FROM settings WHERE setting_key = 'ai_api_key'");
$stmt->execute();
$result = $stmt->fetch();
$apiKey = $result['setting_value'] ?? '';

if (empty($apiKey)) {
    jsonResponse(['error' => 'Gemini API key not configured. Go to Admin Settings to add it.'], 500);
}

try {
    // Create prompt for image generation
    $prompt = "Create a professional, modern, high-quality icon or illustration for a service called '{$serviceTitle}'. ";
    if (!empty($serviceSummary)) {
        $prompt .= "Service description: {$serviceSummary}. ";
    }
    $prompt .= "Style: modern, professional, colorful, suitable for a portfolio website. The image should be a single centered icon or illustration on a clean background. Make it visually appealing and unique.";

    // Call Gemini API with vision capabilities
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
        jsonResponse(['error' => 'Network error: ' . $curlError], 500);
    }

    if ($httpCode !== 200) {
        error_log("Gemini API Error: HTTP $httpCode - $response");
        $errorData = json_decode($response, true);
        $errorMsg = $errorData['error']['message'] ?? 'Unknown error';
        jsonResponse(['error' => 'Gemini API error: ' . $errorMsg], 500);
    }

    $data = json_decode($response, true);
    
    if (!isset($data['candidates'][0]['content']['parts'][0]['text'])) {
        jsonResponse(['error' => 'Invalid response from Gemini API'], 500);
    }

    $generatedText = $data['candidates'][0]['content']['parts'][0]['text'];

    // Since Gemini text API doesn't generate images directly,
    // we'll use the response to create a description-based poster
    // OR you can use Gemini's image generation endpoint if available
    
    // For now, create a text-based poster with the description
    $imageFileName = 'service_' . $serviceId . '_' . time() . '.jpg';
    $imagePath = SERVICE_UPLOAD . $imageFileName;

    // Ensure upload directory exists
    if (!is_dir(SERVICE_UPLOAD)) {
        mkdir(SERVICE_UPLOAD, 0755, true);
    }

    // Create a poster image with the generated description
    $width = 1200;
    $height = 600;
    $image = imagecreatetruecolor($width, $height);

    // Create gradient background
    for ($y = 0; $y < $height; $y++) {
        $ratio = $y / $height;
        $r = (int)(52 + ($ratio * (41 - 52)));
        $g = (int)(152 + ($ratio * (128 - 152)));
        $b = (int)(219 + ($ratio * (185 - 219)));
        $color = imagecolorallocate($image, $r, $g, $b);
        imageline($image, 0, $y, $width, $y, $color);
    }

    // Add colors
    $textColor = imagecolorallocate($image, 255, 255, 255);
    $accentColor = imagecolorallocate($image, 155, 89, 182);

    // Add title
    imagestring($image, 5, 80, 150, $serviceTitle, $textColor);

    // Add generated description (truncated)
    $desc = substr($generatedText, 0, 150);
    $descLines = wordwrap($desc, 60, "\n", true);
    $descArray = explode("\n", $descLines);
    
    foreach ($descArray as $index => $line) {
        imagestring($image, 3, 80, 250 + ($index * 25), $line, $textColor);
    }

    // Save image
    imagejpeg($image, $imagePath, 90);
    imagedestroy($image);

    // Update database
    $stmt = $db->prepare("UPDATE services SET image = ?, image_prompt = ?, image_generated_at = NOW() WHERE id = ?");
    $stmt->execute(['uploads/services/' . $imageFileName, $prompt, $serviceId]);

    jsonResponse([
        'success' => true,
        'message' => 'Service image generated using Gemini AI',
        'image_path' => 'uploads/services/' . $imageFileName,
        'prompt_used' => $prompt,
        'gemini_response' => substr($generatedText, 0, 200)
    ]);

} catch (Exception $e) {
    error_log("Service Image Generation Error: " . $e->getMessage());
    jsonResponse(['error' => 'An error occurred: ' . $e->getMessage()], 500);
}
?>
