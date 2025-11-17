<?php
require_once __DIR__ . '/../../config/config.php';
requireLogin();

header('Content-Type: application/json');

$type = sanitize($_POST['type'] ?? '');
$data = $_POST['data'] ?? '';

if (empty($type) || empty($data)) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing parameters']);
    exit;
}

require_once __DIR__ . '/../../includes/AI.php';
$ai = new AI();

$result = '';

try {
    switch ($type) {
        case 'skill':
            $result = $ai->generateSkillSummary($data, '');
            break;
        
        case 'service':
            $result = $ai->generateServiceDescription($data, '');
            break;
        
        case 'project':
            $result = $ai->generateProjectSummary($data, '');
            break;
        
        case 'certificate':
            $result = $ai->generateCertificateDescription($data, '');
            break;
        
        default:
            http_response_code(400);
            echo json_encode(['error' => 'Invalid type']);
            exit;
    }
    
    // Check if result is empty
    if (empty($result)) {
        error_log("AI Generation failed for type: $type, data: $data");
        
        // Try to provide more specific error information
        $database = new Database();
        $db = $database->getConnection();
        
        $stmt = $db->prepare("SELECT setting_key, setting_value FROM settings WHERE setting_key LIKE 'ai_%'");
        $stmt->execute();
        $settings = $stmt->fetchAll();
        
        $hasUrl = false;
        $hasKey = false;
        $platform = 'gemini';
        
        foreach ($settings as $setting) {
            if ($setting['setting_key'] === 'ai_api_url' && !empty($setting['setting_value'])) {
                $hasUrl = true;
            }
            if ($setting['setting_key'] === 'ai_api_key' && !empty($setting['setting_value'])) {
                $hasKey = true;
            }
            if ($setting['setting_key'] === 'ai_platform') {
                $platform = $setting['setting_value'];
            }
        }
        
        // Check if key is in URL (backward compatibility)
        if (!$hasKey) {
            foreach ($settings as $setting) {
                if ($setting['setting_key'] === 'ai_api_url' && strpos($setting['setting_value'], 'key=') !== false) {
                    $hasKey = true;
                    break;
                }
            }
        }
        
        // Validate configuration
        if (!$hasUrl || !$hasKey) {
            http_response_code(500);
            echo json_encode([
                'error' => 'AI not configured. Please go to Admin Settings and configure AI platform and API key.',
                'details' => [
                    'api_url_configured' => $hasUrl,
                    'api_key_configured' => $hasKey
                ]
            ]);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to generate description. Please check if your API credentials are valid and have not exceeded rate limits.']);
        }
        exit;
    }
    
    echo json_encode(['success' => true, 'description' => $result]);
    
} catch (Exception $e) {
    error_log("AI Generation Exception: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Error: ' . $e->getMessage()]);
    exit;
}
?>
