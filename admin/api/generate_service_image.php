<?php
/**
 * Generate Service Image Poster using GD Library
 * Creates a professional landscape poster with service title and summary
 * Endpoint: /admin/api/generate_service_image.php
 */

// Set error reporting to catch all errors
error_reporting(E_ALL);
ini_set('display_errors', 0);

require_once __DIR__ . '/../../config/config.php';
requireLogin();

header('Content-Type: application/json');

// Check if GD library is enabled
if (!extension_loaded('gd')) {
    http_response_code(500);
    echo json_encode(['error' => 'GD library is not enabled. Please enable it in php.ini']);
    exit;
}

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
    
    // Create landscape poster image (1200x600px)
    $width = 1200;
    $height = 600;
    $image = @imagecreatetruecolor($width, $height);
    
    if (!$image) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to create image resource. GD library may not be properly configured.']);
        exit;
    }
    
    // Define color palette with gradients
    $colors = [
        'bg1' => imagecolorallocate($image, 52, 152, 219),      // Blue
        'bg2' => imagecolorallocate($image, 41, 128, 185),      // Darker Blue
        'accent' => imagecolorallocate($image, 155, 89, 182),   // Purple
        'text_main' => imagecolorallocate($image, 255, 255, 255), // White
        'text_secondary' => imagecolorallocate($image, 230, 230, 230), // Light Gray
        'border' => imagecolorallocate($image, 155, 89, 182)    // Purple
    ];
    
    // Create gradient background
    for ($y = 0; $y < $height; $y++) {
        $ratio = $y / $height;
        $r = (int)(52 + ($ratio * (41 - 52)));
        $g = (int)(152 + ($ratio * (128 - 152)));
        $b = (int)(219 + ($ratio * (185 - 219)));
        $color = imagecolorallocate($image, $r, $g, $b);
        imageline($image, 0, $y, $width, $y, $color);
    }
    
    // Add accent stripe on the left
    $stripeWidth = 8;
    imagefilledrectangle($image, 0, 0, $stripeWidth, $height, $colors['accent']);
    
    // Add decorative circles
    $circleColor = imagecolorallocate($image, 155, 89, 182);
    imagefilledellipse($image, $width - 100, 100, 200, 200, $circleColor);
    imagefilledellipse($image, 100, $height - 80, 150, 150, $circleColor);
    
    // Add semi-transparent overlay for better text readability
    $overlay = imagecreatetruecolor($width, $height);
    imagealphablending($overlay, false);
    $transparent = imagecolorallocatealpha($overlay, 0, 0, 0, 65);
    imagefilledrectangle($overlay, 0, 0, $width, $height, $transparent);
    imagecopy($image, $overlay, 0, 0, 0, 0, $width, $height);
    imagedestroy($overlay);
    
    // Prepare text
    $title = $serviceTitle;
    $summary = !empty($serviceSummary) ? substr($serviceSummary, 0, 120) : 'Professional Service';
    
    // Add title text
    $fontSize = 5;
    $titleY = 150;
    $titleX = 80;
    
    // Draw title with better positioning
    $titleLines = wordwrap($title, 40, "\n", true);
    $titleArray = explode("\n", $titleLines);
    
    foreach ($titleArray as $index => $line) {
        imagestring($image, $fontSize, $titleX, $titleY + ($index * 40), $line, $colors['text_main']);
    }
    
    // Add summary text
    $summaryY = $titleY + (count($titleArray) * 40) + 30;
    $summaryLines = wordwrap($summary, 60, "\n", true);
    $summaryArray = explode("\n", $summaryLines);
    
    foreach ($summaryArray as $index => $line) {
        imagestring($image, 3, $titleX, $summaryY + ($index * 25), $line, $colors['text_secondary']);
    }
    
    // Add decorative line
    imageline($image, $titleX, $summaryY - 15, $titleX + 400, $summaryY - 15, $colors['accent']);
    
    // Generate unique filename
    $imageFileName = 'service_' . $serviceId . '_' . time() . '.jpg';
    $imagePath = SERVICE_UPLOAD . $imageFileName;
    
    // Save image with error checking
    $saveResult = @imagejpeg($image, $imagePath, 90);
    
    if (!$saveResult) {
        @imagedestroy($image);
        http_response_code(500);
        echo json_encode(['error' => 'Failed to save image. Check directory permissions.']);
        exit;
    }
    
    // Verify file was actually created
    if (!file_exists($imagePath)) {
        @imagedestroy($image);
        http_response_code(500);
        echo json_encode(['error' => 'Image file was not created. Check disk space and permissions.']);
        exit;
    }
    
    @imagedestroy($image);
    
    // Create prompt for reference
    $prompt = "Professional service poster for '{$serviceTitle}': {$summary}";
    
    // Update database with image path and prompt
    $stmt = $db->prepare("UPDATE services SET image = ?, image_prompt = ?, image_generated_at = NOW() WHERE id = ?");
    $stmt->execute(['uploads/services/' . $imageFileName, $prompt, $serviceId]);

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'Service poster generated successfully',
        'image_path' => 'uploads/services/' . $imageFileName,
        'prompt_used' => $prompt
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
