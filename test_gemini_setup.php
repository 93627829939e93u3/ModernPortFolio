<?php
/**
 * Test Gemini Setup
 * Checks if everything is configured correctly
 */

require_once __DIR__ . '/config/config.php';

// Check if logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: ' . ADMIN_URL . 'login.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Get API key
$stmt = $db->prepare("SELECT setting_value FROM settings WHERE setting_key = 'ai_api_key'");
$stmt->execute();
$result = $stmt->fetch();
$apiKey = $result['setting_value'] ?? '';

// Check GD
$gdEnabled = extension_loaded('gd');

// Check directory
$uploadDir = SERVICE_UPLOAD;
$dirExists = is_dir($uploadDir);
$dirWritable = $dirExists && is_writable($uploadDir);

// Check database columns
$checkStmt = $db->query("SHOW COLUMNS FROM services LIKE 'image'");
$imageColumnExists = $checkStmt && $checkStmt->rowCount() > 0;

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gemini Setup Test</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <div class="min-h-screen py-12 px-4">
        <div class="max-w-2xl mx-auto">
            <div class="bg-white rounded-lg shadow-lg p-8">
                <h1 class="text-3xl font-bold text-gray-900 mb-8">
                    <i class="fas fa-check-circle mr-2"></i>Gemini Setup Test
                </h1>

                <!-- API Key Status -->
                <div class="mb-6 p-6 rounded-lg <?= !empty($apiKey) ? 'bg-green-50 border border-green-200' : 'bg-red-50 border border-red-200' ?>">
                    <h2 class="font-bold text-lg mb-2 <?= !empty($apiKey) ? 'text-green-900' : 'text-red-900' ?>">
                        <i class="fas <?= !empty($apiKey) ? 'fa-check-circle text-green-600' : 'fa-times-circle text-red-600' ?> mr-2"></i>
                        Gemini API Key
                    </h2>
                    <?php if (!empty($apiKey)): ?>
                        <p class="text-green-800">
                            ✓ API key is configured
                            <br><small class="text-green-700">Key: <?= substr($apiKey, 0, 10) ?>...<?= substr($apiKey, -10) ?></small>
                        </p>
                    <?php else: ?>
                        <p class="text-red-800 mb-4">
                            ✗ API key is NOT configured
                        </p>
                        <div class="bg-white p-4 rounded border border-red-200">
                            <p class="font-bold text-gray-900 mb-2">How to fix:</p>
                            <ol class="list-decimal list-inside text-gray-700 space-y-1">
                                <li>Get API key: <a href="https://makersuite.google.com/app/apikey" target="_blank" class="text-blue-600 hover:underline">https://makersuite.google.com/app/apikey</a></li>
                                <li>Go to Admin Panel → Settings</li>
                                <li>Find "AI API Key" field</li>
                                <li>Paste your API key</li>
                                <li>Click Save</li>
                                <li>Come back here to verify</li>
                            </ol>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- GD Library Status -->
                <div class="mb-6 p-6 rounded-lg <?= $gdEnabled ? 'bg-green-50 border border-green-200' : 'bg-red-50 border border-red-200' ?>">
                    <h2 class="font-bold text-lg mb-2 <?= $gdEnabled ? 'text-green-900' : 'text-red-900' ?>">
                        <i class="fas <?= $gdEnabled ? 'fa-check-circle text-green-600' : 'fa-times-circle text-red-600' ?> mr-2"></i>
                        GD Library
                    </h2>
                    <?php if ($gdEnabled): ?>
                        <p class="text-green-800">✓ GD library is enabled</p>
                    <?php else: ?>
                        <p class="text-red-800 mb-4">✗ GD library is NOT enabled</p>
                        <div class="bg-white p-4 rounded border border-red-200">
                            <p class="font-bold text-gray-900 mb-2">How to fix:</p>
                            <ol class="list-decimal list-inside text-gray-700 space-y-1">
                                <li>Open: <code class="bg-gray-100 px-2 py-1 rounded">C:\xampp\php\php.ini</code></li>
                                <li>Find: <code class="bg-gray-100 px-2 py-1 rounded">;extension=gd</code></li>
                                <li>Remove semicolon: <code class="bg-gray-100 px-2 py-1 rounded">extension=gd</code></li>
                                <li>Save file</li>
                                <li>Restart Apache (XAMPP Control Panel)</li>
                                <li>Refresh this page</li>
                            </ol>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Upload Directory Status -->
                <div class="mb-6 p-6 rounded-lg <?= $dirWritable ? 'bg-green-50 border border-green-200' : 'bg-red-50 border border-red-200' ?>">
                    <h2 class="font-bold text-lg mb-2 <?= $dirWritable ? 'text-green-900' : 'text-red-900' ?>">
                        <i class="fas <?= $dirWritable ? 'fa-check-circle text-green-600' : 'fa-times-circle text-red-600' ?> mr-2"></i>
                        Upload Directory
                    </h2>
                    <?php if ($dirWritable): ?>
                        <p class="text-green-800">✓ Directory exists and is writable</p>
                        <p class="text-sm text-green-700 mt-2">Path: <?= htmlspecialchars($uploadDir) ?></p>
                    <?php else: ?>
                        <p class="text-red-800 mb-4">✗ Directory issue</p>
                        <div class="bg-white p-4 rounded border border-red-200">
                            <?php if (!$dirExists): ?>
                                <p class="text-gray-700 mb-2">Directory does not exist. It will be created automatically.</p>
                            <?php else: ?>
                                <p class="text-gray-700 mb-2">Directory exists but is not writable.</p>
                                <p class="text-sm text-gray-600">Right-click folder → Properties → Security → Edit → Full Control</p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Database Columns Status -->
                <div class="mb-6 p-6 rounded-lg <?= $imageColumnExists ? 'bg-green-50 border border-green-200' : 'bg-red-50 border border-red-200' ?>">
                    <h2 class="font-bold text-lg mb-2 <?= $imageColumnExists ? 'text-green-900' : 'text-red-900' ?>">
                        <i class="fas <?= $imageColumnExists ? 'fa-check-circle text-green-600' : 'fa-times-circle text-red-600' ?> mr-2"></i>
                        Database Columns
                    </h2>
                    <?php if ($imageColumnExists): ?>
                        <p class="text-green-800">✓ Database columns exist</p>
                    <?php else: ?>
                        <p class="text-red-800 mb-4">✗ Database columns missing</p>
                        <div class="bg-white p-4 rounded border border-red-200">
                            <p class="text-gray-700 mb-2">Run migration:</p>
                            <a href="<?= ADMIN_URL ?>../run_migration.php" class="inline-block bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                                <i class="fas fa-database mr-2"></i>Run Migration
                            </a>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Overall Status -->
                <div class="p-6 rounded-lg <?= (!empty($apiKey) && $gdEnabled && $dirWritable && $imageColumnExists) ? 'bg-green-50 border border-green-200' : 'bg-yellow-50 border border-yellow-200' ?>">
                    <h2 class="font-bold text-lg mb-2 <?= (!empty($apiKey) && $gdEnabled && $dirWritable && $imageColumnExists) ? 'text-green-900' : 'text-yellow-900' ?>">
                        <i class="fas <?= (!empty($apiKey) && $gdEnabled && $dirWritable && $imageColumnExists) ? 'fa-check-circle text-green-600' : 'fa-exclamation-circle text-yellow-600' ?> mr-2"></i>
                        Overall Status
                    </h2>
                    <?php if (!empty($apiKey) && $gdEnabled && $dirWritable && $imageColumnExists): ?>
                        <p class="text-green-800 mb-4">✓ Everything is configured correctly!</p>
                        <a href="<?= ADMIN_URL ?>services.php" class="inline-block bg-green-600 text-white px-6 py-2 rounded hover:bg-green-700">
                            <i class="fas fa-arrow-right mr-2"></i>Go to Services Manager
                        </a>
                    <?php else: ?>
                        <p class="text-yellow-800">⚠ Please fix the issues above, then refresh this page.</p>
                        <button onclick="location.reload()" class="mt-4 inline-block bg-yellow-600 text-white px-6 py-2 rounded hover:bg-yellow-700">
                            <i class="fas fa-sync mr-2"></i>Refresh
                        </button>
                    <?php endif; ?>
                </div>

                <!-- Quick Links -->
                <div class="mt-8 pt-8 border-t">
                    <h3 class="font-bold text-gray-900 mb-4">Quick Links</h3>
                    <div class="grid grid-cols-2 gap-4">
                        <a href="https://makersuite.google.com/app/apikey" target="_blank" class="block p-4 bg-blue-50 border border-blue-200 rounded hover:bg-blue-100 transition">
                            <i class="fas fa-key text-blue-600 mr-2"></i>Get API Key
                        </a>
                        <a href="<?= ADMIN_URL ?>settings.php" class="block p-4 bg-purple-50 border border-purple-200 rounded hover:bg-purple-100 transition">
                            <i class="fas fa-cog text-purple-600 mr-2"></i>Admin Settings
                        </a>
                        <a href="<?= ADMIN_URL ?>services.php" class="block p-4 bg-green-50 border border-green-200 rounded hover:bg-green-100 transition">
                            <i class="fas fa-image text-green-600 mr-2"></i>Services Manager
                        </a>
                        <a href="<?= ADMIN_URL ?>../GEMINI_IMAGE_SETUP.md" target="_blank" class="block p-4 bg-orange-50 border border-orange-200 rounded hover:bg-orange-100 transition">
                            <i class="fas fa-book text-orange-600 mr-2"></i>Setup Guide
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
