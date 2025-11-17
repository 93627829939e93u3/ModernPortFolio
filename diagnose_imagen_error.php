<?php
/**
 * Diagnose Gemini Imagen Image Generation Error
 * Checks all requirements for Imagen API
 */

require_once __DIR__ . '/config/config.php';

// Check if logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: ' . ADMIN_URL . 'login.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();

$issues = [];
$success = [];

// 1. Check API Key
$stmt = $db->prepare("SELECT setting_value FROM settings WHERE setting_key = 'ai_api_key'");
$stmt->execute();
$result = $stmt->fetch();
$apiKey = $result['setting_value'] ?? '';

if (!empty($apiKey)) {
    $success[] = '✓ Gemini API key is configured';
    $success[] = '  Key: ' . substr($apiKey, 0, 10) . '...' . substr($apiKey, -10);
} else {
    $issues[] = '✗ Gemini API key NOT configured';
}

// 2. Check cURL
if (extension_loaded('curl')) {
    $success[] = '✓ cURL extension is enabled';
} else {
    $issues[] = '✗ cURL extension is NOT enabled';
}

// 3. Check GD Library
if (extension_loaded('gd')) {
    $success[] = '✓ GD library is enabled';
} else {
    $issues[] = '✗ GD library is NOT enabled';
}

// 4. Check Upload Directory
$uploadDir = SERVICE_UPLOAD;
if (is_dir($uploadDir)) {
    $success[] = '✓ Upload directory exists: ' . $uploadDir;
    
    if (is_writable($uploadDir)) {
        $success[] = '✓ Upload directory is writable';
    } else {
        $issues[] = '✗ Upload directory is NOT writable';
    }
} else {
    $issues[] = '✗ Upload directory does NOT exist: ' . $uploadDir;
}

// 5. Check Database Columns
$checkStmt = $db->query("SHOW COLUMNS FROM services LIKE 'image'");
if ($checkStmt && $checkStmt->rowCount() > 0) {
    $success[] = '✓ Database columns exist (image, image_prompt, image_generated_at)';
} else {
    $issues[] = '✗ Database columns are MISSING';
}

// 6. Test API Key Validity
if (!empty($apiKey)) {
    $testUrl = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key=" . urlencode($apiKey);
    
    $testPayload = [
        'contents' => [
            [
                'parts' => [
                    ['text' => 'Test']
                ]
            ]
        ]
    ];
    
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $testUrl,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode($testPayload),
        CURLOPT_SSL_VERIFYPEER => false
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode === 200) {
        $success[] = '✓ Gemini API key is VALID';
    } else {
        $issues[] = '✗ Gemini API key is INVALID or API error (HTTP ' . $httpCode . ')';
    }
}

// 7. Check PHP Settings
$success[] = '✓ PHP Version: ' . phpversion();
$success[] = '✓ Memory Limit: ' . ini_get('memory_limit');
$success[] = '✓ Max Execution Time: ' . ini_get('max_execution_time') . ' seconds';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Imagen Error Diagnosis</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <div class="min-h-screen py-12 px-4">
        <div class="max-w-2xl mx-auto">
            <div class="bg-white rounded-lg shadow-lg p-8">
                <h1 class="text-3xl font-bold text-gray-900 mb-8">
                    <i class="fas fa-stethoscope mr-2"></i>Imagen Error Diagnosis
                </h1>

                <!-- Success Messages -->
                <?php if (!empty($success)): ?>
                    <div class="mb-8">
                        <h2 class="text-xl font-bold text-green-900 mb-4">
                            <i class="fas fa-check-circle mr-2"></i>Working Components
                        </h2>
                        <div class="space-y-2">
                            <?php foreach ($success as $msg): ?>
                                <div class="bg-green-50 border border-green-200 rounded-lg p-3">
                                    <p class="text-green-800 text-sm"><?= htmlspecialchars($msg) ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Issues -->
                <?php if (!empty($issues)): ?>
                    <div class="mb-8">
                        <h2 class="text-xl font-bold text-red-900 mb-4">
                            <i class="fas fa-exclamation-circle mr-2"></i>Issues Found
                        </h2>
                        <div class="space-y-4">
                            <?php foreach ($issues as $issue): ?>
                                <div class="bg-red-50 border-2 border-red-200 rounded-lg p-4">
                                    <p class="text-red-800 font-bold"><?= htmlspecialchars($issue) ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Solutions -->
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-6 mb-8">
                    <h2 class="font-bold text-blue-900 mb-4">
                        <i class="fas fa-lightbulb mr-2"></i>Solutions
                    </h2>
                    
                    <?php if (in_array('✗ Gemini API key NOT configured', $issues)): ?>
                        <div class="mb-4 pb-4 border-b">
                            <p class="text-blue-800 font-bold mb-2">1. Add Gemini API Key</p>
                            <ol class="list-decimal list-inside text-blue-800 space-y-1 ml-2">
                                <li>Get key: <a href="https://makersuite.google.com/app/apikey" target="_blank" class="text-blue-600 hover:underline">https://makersuite.google.com/app/apikey</a></li>
                                <li>Admin Panel → Settings</li>
                                <li>Find "AI API Key" field</li>
                                <li>Paste your API key</li>
                                <li>Click Save</li>
                            </ol>
                        </div>
                    <?php endif; ?>

                    <?php if (in_array('✗ cURL extension is NOT enabled', $issues)): ?>
                        <div class="mb-4 pb-4 border-b">
                            <p class="text-blue-800 font-bold mb-2">2. Enable cURL</p>
                            <ol class="list-decimal list-inside text-blue-800 space-y-1 ml-2">
                                <li>Edit: C:\xampp\php\php.ini</li>
                                <li>Find: ;extension=curl</li>
                                <li>Change to: extension=curl</li>
                                <li>Save file</li>
                                <li>Restart Apache</li>
                            </ol>
                        </div>
                    <?php endif; ?>

                    <?php if (in_array('✗ GD library is NOT enabled', $issues)): ?>
                        <div class="mb-4 pb-4 border-b">
                            <p class="text-blue-800 font-bold mb-2">3. Enable GD Library</p>
                            <ol class="list-decimal list-inside text-blue-800 space-y-1 ml-2">
                                <li>Edit: C:\xampp\php\php.ini</li>
                                <li>Find: ;extension=gd</li>
                                <li>Change to: extension=gd</li>
                                <li>Save file</li>
                                <li>Restart Apache</li>
                            </ol>
                        </div>
                    <?php endif; ?>

                    <?php if (in_array('✗ Upload directory is NOT writable', $issues)): ?>
                        <div class="mb-4 pb-4 border-b">
                            <p class="text-blue-800 font-bold mb-2">4. Fix Directory Permissions</p>
                            <ol class="list-decimal list-inside text-blue-800 space-y-1 ml-2">
                                <li>Right-click uploads/services/ folder</li>
                                <li>Properties → Security → Edit</li>
                                <li>Select your user</li>
                                <li>Check "Full Control"</li>
                                <li>Apply → OK</li>
                            </ol>
                        </div>
                    <?php endif; ?>

                    <?php if (in_array('✗ Database columns are MISSING', $issues)): ?>
                        <div class="mb-4 pb-4 border-b">
                            <p class="text-blue-800 font-bold mb-2">5. Run Database Migration</p>
                            <ol class="list-decimal list-inside text-blue-800 space-y-1 ml-2">
                                <li>Visit: <a href="<?= BASE_URL ?>apply_migration.php" class="text-blue-600 hover:underline">apply_migration.php</a></li>
                                <li>Click "Apply Migration"</li>
                                <li>Verify all columns are added</li>
                            </ol>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Status -->
                <?php if (empty($issues)): ?>
                    <div class="bg-green-50 border-2 border-green-200 rounded-lg p-8 text-center">
                        <div class="text-6xl text-green-600 mb-4">✓</div>
                        <h3 class="text-2xl font-bold text-green-900 mb-2">All Systems Go!</h3>
                        <p class="text-green-800 mb-6">Everything is configured correctly.</p>
                        <a href="<?= ADMIN_URL ?>services.php" class="inline-block bg-green-600 text-white px-6 py-3 rounded-lg hover:bg-green-700">
                            <i class="fas fa-arrow-right mr-2"></i>Go to Services Manager
                        </a>
                    </div>
                <?php else: ?>
                    <div class="bg-yellow-50 border-2 border-yellow-200 rounded-lg p-8 text-center">
                        <div class="text-6xl text-yellow-600 mb-4">⚠</div>
                        <h3 class="text-2xl font-bold text-yellow-900 mb-2">Issues Found</h3>
                        <p class="text-yellow-800 mb-6">Please fix the issues above, then refresh this page.</p>
                        <button onclick="location.reload()" class="inline-block bg-yellow-600 text-white px-6 py-3 rounded-lg hover:bg-yellow-700">
                            <i class="fas fa-sync mr-2"></i>Refresh & Check Again
                        </button>
                    </div>
                <?php endif; ?>

                <!-- Check Server Error Logs -->
                <div class="mt-8 pt-8 border-t">
                    <h3 class="font-bold text-gray-900 mb-4">
                        <i class="fas fa-file-alt mr-2"></i>Check Error Logs
                    </h3>
                    <p class="text-gray-700 mb-3">If you still get 500 error, check:</p>
                    <code class="block bg-gray-100 p-3 rounded text-sm">
                        C:\xampp\apache\logs\error.log
                    </code>
                    <p class="text-sm text-gray-600 mt-2">Look for recent errors related to image generation</p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
