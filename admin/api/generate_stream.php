<?php
require_once __DIR__ . '/../../config/config.php';
requireLogin();

header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');
header('X-Accel-Buffering: no');

$type = sanitize($_GET['type'] ?? '');
$data = $_GET['data'] ?? '';

if (empty($type) || empty($data)) {
    http_response_code(400);
    echo "data: " . json_encode(['error' => 'Missing parameters']) . "\n\n";
    flush();
    exit;
}

try {
    // Get database connection for settings
    $database = new Database();
    $db = $database->getConnection();
    
    // Get AI settings
    $stmt = $db->prepare("SELECT setting_key, setting_value FROM settings WHERE setting_key LIKE 'ai_%'");
    $stmt->execute();
    $settings_data = $stmt->fetchAll();
    
    $settings = [];
    foreach ($settings_data as $row) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    
    $apiUrl = $settings['ai_api_url'] ?? '';
    $apiKey = $settings['ai_api_key'] ?? '';
    $platform = $settings['ai_platform'] ?? 'gemini';
    
    // If API key is not set separately, try to extract from URL (for backward compatibility)
    if (empty($apiKey) && strpos($apiUrl, 'key=') !== false) {
        // Extract key from URL: ?key=xxx
        preg_match('/key=([^&]+)/', $apiUrl, $matches);
        if (!empty($matches[1])) {
            $apiKey = $matches[1];
        }
    }
    
    // Validate configuration
    if (empty($apiUrl) || empty($apiKey)) {
        echo "data: " . json_encode(['error' => 'AI not configured']) . "\n\n";
        flush();
        exit;
    }
    
    // Prepare the prompt based on type
    $prompt = '';
    switch ($type) {
        case 'skill':
            $prompt = "Write a brief 2-3 sentence professional summary about the skill '{$data}'. Focus on its importance and use cases.";
            break;
        case 'service':
            $prompt = "Write a professional description for a service called '{$data}'. Make it compelling and highlight benefits in 2-3 sentences.";
            break;
        case 'project':
            $prompt = "Write a brief professional summary about the project '{$data}' highlighting its purpose and key features in 2-3 sentences.";
            break;
        case 'certificate':
            $prompt = "Write a brief professional description about the certification '{$data}' highlighting its value and relevance in 2-3 sentences.";
            break;
        default:
            echo "data: " . json_encode(['error' => 'Invalid type']) . "\n\n";
            flush();
            exit;
    }
    
    // Check if Gemini API
    $isGemini = strpos($apiUrl, 'generativelanguage.googleapis.com') !== false;
    
    // Use cURL to fetch response
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 60);
    
    if ($isGemini) {
        $requestBody = json_encode([
            'contents' => [
                [
                    'parts' => [
                        ['text' => $prompt]
                    ]
                ]
            ]
        ]);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    } else {
        $requestBody = json_encode([
            'model' => 'gpt-3.5-turbo',
            'messages' => [
                ['role' => 'user', 'content' => $prompt]
            ],
            'max_tokens' => 500,
            'temperature' => 0.7
        ]);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $apiKey,
            'Content-Type: application/json'
        ]);
    }
    
    curl_setopt($ch, CURLOPT_POSTFIELDS, $requestBody);
    
    // Execute request
    $responseBody = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    // Handle cURL errors
    if ($error) {
        echo "data: " . json_encode(['error' => 'cURL Error: ' . $error]) . "\n\n";
        flush();
        exit;
    }
    
    // Handle HTTP errors
    if ($httpCode !== 200) {
        error_log("Stream API HTTP Error $httpCode: $responseBody");
        echo "data: " . json_encode(['error' => "HTTP $httpCode Error"]) . "\n\n";
        flush();
        exit;
    }
    
    // Parse JSON response
    $response = json_decode($responseBody, true);
    if (!$response) {
        error_log("Stream API JSON Parse Error: $responseBody");
        echo "data: " . json_encode(['error' => 'Invalid JSON response']) . "\n\n";
        flush();
        exit;
    }
    
    // Extract text based on API type
    $text = '';
    if ($isGemini) {
        $text = $response['candidates'][0]['content']['parts'][0]['text'] ?? '';
    } else {
        $text = $response['choices'][0]['message']['content'] ?? '';
    }
    
    if (empty($text)) {
        error_log("Stream API No Text: " . json_encode($response));
        echo "data: " . json_encode(['error' => 'No text in API response']) . "\n\n";
        flush();
        exit;
    }
    
    // Stream the text in chunks
    $chunkSize = 60;
    $textLength = strlen($text);
    
    for ($i = 0; $i < $textLength; $i += $chunkSize) {
        $chunk = substr($text, $i, $chunkSize);
        echo "data: " . json_encode(['chunk' => $chunk]) . "\n\n";
        flush();
        usleep(30000); // 30ms delay between chunks
    }
    
    // Send completion signal
    echo "data: " . json_encode(['complete' => true, 'total' => $textLength]) . "\n\n";
    flush();
    
} catch (Exception $e) {
    error_log("Stream API Exception: " . $e->getMessage());
    echo "data: " . json_encode(['error' => $e->getMessage()]) . "\n\n";
    flush();
    exit;
}
?>
