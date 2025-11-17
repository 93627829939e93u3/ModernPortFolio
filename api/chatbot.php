<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/Chatbot.php';

header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');
header('X-Accel-Buffering: no');

$message = sanitize($_GET['message'] ?? '');

if (empty($message)) {
    http_response_code(400);
    echo "data: " . json_encode(['error' => 'Missing message']) . "\n\n";
    flush();
    exit;
}

try {
    // Initialize chatbot
    $chatbot = new Chatbot();
    
    // Check if chatbot is enabled
    if (!$chatbot->isEnabled()) {
        echo "data: " . json_encode(['error' => 'Chatbot is disabled']) . "\n\n";
        flush();
        exit;
    }
    
    // Generate response
    $response = $chatbot->generateResponse($message);
    
    // Validate response
    if (empty(trim($response))) {
        echo "data: " . json_encode(['error' => 'Empty response from chatbot']) . "\n\n";
        flush();
        exit;
    }
    
    // Stream response character by character for typing effect
    $chars = str_split($response);
    if (!empty($chars)) {
        foreach ($chars as $char) {
            echo "data: " . json_encode(['char' => $char]) . "\n\n";
            flush();
            usleep(20000); // 20ms delay between characters
        }
    }
    
    // Send completion signal
    echo "data: " . json_encode(['done' => true]) . "\n\n";
    flush();
    
} catch (Exception $e) {
    error_log("Chatbot API Exception: " . $e->getMessage());
    echo "data: " . json_encode(['error' => 'Error: ' . $e->getMessage()]) . "\n\n";
    flush();
}
