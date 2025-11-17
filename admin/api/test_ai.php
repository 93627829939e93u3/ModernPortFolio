<?php
require_once __DIR__ . '/../../config/config.php';
requireLogin();

header('Content-Type: application/json');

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

// Extract key from URL if not set separately
if (empty($apiKey) && strpos($apiUrl, 'key=') !== false) {
    preg_match('/key=([^&]+)/', $apiUrl, $matches);
    if (!empty($matches[1])) {
        $apiKey = $matches[1];
    }
}

if (empty($apiUrl) || empty($apiKey)) {
    echo json_encode([
        'success' => false,
        'status' => 'INACTIVE',
        'message' => 'AI API not configured',
        'error' => 'Missing API URL or key',
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    exit;
}

try {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
    
    if ($platform === 'gemini') {
        // Gemini API test
        $requestBody = json_encode([
            'contents' => [
                [
                    'parts' => [
                        ['text' => 'Hello, this is an API test. Please respond with a single word.']
                    ]
                ]
            ]
        ]);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    } elseif ($platform === 'openai') {
        // OpenAI API test
        $requestBody = json_encode([
            'model' => 'gpt-3.5-turbo',
            'messages' => [
                ['role' => 'user', 'content' => 'Hello, this is an API test. Please respond with a single word.']
            ],
            'max_tokens' => 10,
            'temperature' => 0.7
        ]);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $apiKey,
            'Content-Type: application/json'
        ]);
    } elseif ($platform === 'claude') {
        // Claude API test
        $requestBody = json_encode([
            'model' => 'claude-3-haiku-20240307',
            'max_tokens' => 10,
            'messages' => [
                ['role' => 'user', 'content' => 'Hello, this is an API test. Please respond with a single word.']
            ]
        ]);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'x-api-key: ' . $apiKey,
            'Content-Type: application/json',
            'anthropic-version: 2023-06-01'
        ]);
    }
    
    curl_setopt($ch, CURLOPT_POSTFIELDS, $requestBody);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    if ($error) {
        echo json_encode([
            'success' => false,
            'status' => 'INACTIVE',
            'message' => 'Connection error',
            'error' => $error,
            'timestamp' => date('Y-m-d H:i:s'),
            'platform' => $platform
        ]);
        exit;
    }
    
    if ($httpCode === 200 || $httpCode === 201) {
        echo json_encode([
            'success' => true,
            'status' => 'ACTIVE',
            'message' => 'API is working correctly',
            'httpCode' => $httpCode,
            'platform' => $platform,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
    } elseif ($httpCode === 401 || $httpCode === 403) {
        echo json_encode([
            'success' => false,
            'status' => 'INACTIVE',
            'message' => 'Invalid or expired API key',
            'error' => 'Authentication failed (HTTP ' . $httpCode . ')',
            'httpCode' => $httpCode,
            'platform' => $platform,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
    } elseif ($httpCode === 429) {
        echo json_encode([
            'success' => true,
            'status' => 'ACTIVE (Rate Limited)',
            'message' => 'API is active but rate limited',
            'httpCode' => $httpCode,
            'platform' => $platform,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'status' => 'ERROR',
            'message' => 'API test failed',
            'error' => 'HTTP ' . $httpCode,
            'httpCode' => $httpCode,
            'platform' => $platform,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'status' => 'ERROR',
        'message' => 'Test error',
        'error' => $e->getMessage(),
        'platform' => $platform,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}
