<?php
/**
 * Automatic Poster Generation Fixer
 * Checks and fixes all issues preventing poster generation
 */

require_once __DIR__ . '/config/config.php';

// Check if logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: ' . ADMIN_URL . 'login.php');
    exit;
}

$fixes = [];
$errors = [];
$success = [];

// ============================================
// 1. CHECK AND FIX GD LIBRARY
// ============================================
$gdEnabled = extension_loaded('gd');

if (!$gdEnabled) {
    $errors[] = [
        'issue' => 'GD Library Not Enabled',
        'severity' => 'CRITICAL',
        'solution' => 'Edit php.ini and uncomment extension=gd, then restart Apache'
    ];
} else {
    $success[] = '✓ GD Library is ENABLED';
    
    // Check GD functions
    $functions = ['imagecreatetruecolor', 'imagejpeg', 'imagestring', 'imageline', 'imagecolorallocate'];
    foreach ($functions as $func) {
        if (!function_exists($func)) {
            $errors[] = [
                'issue' => "GD Function Missing: $func",
                'severity' => 'CRITICAL',
                'solution' => 'Reinstall GD library'
            ];
        }
    }
}

// ============================================
// 2. CHECK AND CREATE UPLOAD DIRECTORY
// ============================================
$uploadDir = SERVICE_UPLOAD;

if (!is_dir($uploadDir)) {
    // Try to create it
    if (@mkdir($uploadDir, 0755, true)) {
        $success[] = '✓ Created uploads/services/ directory';
    } else {
        $errors[] = [
            'issue' => 'Cannot Create Upload Directory',
            'severity' => 'CRITICAL',
            'solution' => 'Run: mkdir -p ' . $uploadDir
        ];
    }
} else {
    $success[] = '✓ uploads/services/ directory EXISTS';
}

// ============================================
// 3. CHECK AND FIX DIRECTORY PERMISSIONS
// ============================================
if (is_dir($uploadDir)) {
    if (!is_writable($uploadDir)) {
        // Try to fix permissions
        if (@chmod($uploadDir, 0755)) {
            $success[] = '✓ Fixed directory permissions to 755';
        } else {
            $errors[] = [
                'issue' => 'Directory Not Writable',
                'severity' => 'CRITICAL',
                'solution' => 'Run: chmod 755 ' . $uploadDir
            ];
        }
    } else {
        $perms = substr(sprintf('%o', fileperms($uploadDir)), -4);
        $success[] = '✓ Directory is WRITABLE (permissions: ' . $perms . ')';
    }
}

// ============================================
// 4. CHECK DISK SPACE
// ============================================
$freeSpace = disk_free_space(__DIR__);
if ($freeSpace < 10485760) { // Less than 10MB
    $errors[] = [
        'issue' => 'Low Disk Space',
        'severity' => 'WARNING',
        'solution' => 'Free up at least 100MB of disk space'
    ];
} else {
    $success[] = '✓ Sufficient disk space: ' . formatBytes($freeSpace);
}

// ============================================
// 5. TEST IMAGE CREATION
// ============================================
if ($gdEnabled && is_dir($uploadDir) && is_writable($uploadDir)) {
    try {
        $testImage = imagecreatetruecolor(100, 100);
        if (!$testImage) {
            $errors[] = [
                'issue' => 'Cannot Create Image Resource',
                'severity' => 'CRITICAL',
                'solution' => 'GD library may be corrupted. Reinstall it.'
            ];
        } else {
            $color = imagecolorallocate($testImage, 255, 0, 0);
            imagefilledrectangle($testImage, 0, 0, 100, 100, $color);
            
            $testFile = $uploadDir . 'test_' . time() . '.jpg';
            if (imagejpeg($testImage, $testFile, 90)) {
                if (file_exists($testFile)) {
                    $fileSize = filesize($testFile);
                    @unlink($testFile);
                    $success[] = '✓ Test image created successfully (' . formatBytes($fileSize) . ')';
                } else {
                    $errors[] = [
                        'issue' => 'Image File Not Created',
                        'severity' => 'CRITICAL',
                        'solution' => 'Check disk space and directory permissions'
                    ];
                }
            } else {
                $errors[] = [
                    'issue' => 'imagejpeg() Failed',
                    'severity' => 'CRITICAL',
                    'solution' => 'GD library may not support JPEG. Check php.ini'
                ];
            }
            imagedestroy($testImage);
        }
    } catch (Exception $e) {
        $errors[] = [
            'issue' => 'Image Creation Error: ' . $e->getMessage(),
            'severity' => 'CRITICAL',
            'solution' => 'Check error logs for details'
        ];
    }
}

// ============================================
// 6. CHECK DATABASE
// ============================================
try {
    $database = new Database();
    $db = $database->getConnection();
    $success[] = '✓ Database connection OK';
    
    // Check columns
    $stmt = $db->query("SHOW COLUMNS FROM services LIKE 'image'");
    if ($stmt && $stmt->rowCount() > 0) {
        $success[] = '✓ Database columns exist';
    } else {
        $errors[] = [
            'issue' => 'Database Columns Missing',
            'severity' => 'CRITICAL',
            'solution' => 'Run migration: mysql -u root -p portfolio_db < database/add_service_image.sql'
        ];
    }
} catch (Exception $e) {
    $errors[] = [
        'issue' => 'Database Error: ' . $e->getMessage(),
        'severity' => 'CRITICAL',
        'solution' => 'Check database connection'
    ];
}

// ============================================
// 7. CHECK API ENDPOINT
// ============================================
$apiFile = __DIR__ . '/admin/api/generate_service_image.php';
if (file_exists($apiFile)) {
    $success[] = '✓ API endpoint file exists';
} else {
    $errors[] = [
        'issue' => 'API Endpoint Missing',
        'severity' => 'CRITICAL',
        'solution' => 'File not found: ' . $apiFile
    ];
}

// Helper function
function formatBytes($bytes) {
    $units = ['B', 'KB', 'MB', 'GB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= (1 << (10 * $pow));
    return round($bytes, 2) . ' ' . $units[$pow];
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Poster Generation - Diagnostic & Fix</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <div class="min-h-screen py-12 px-4">
        <div class="max-w-4xl mx-auto">
            <div class="bg-white rounded-lg shadow-lg p-8">
                <div class="text-center mb-8">
                    <h1 class="text-3xl font-bold text-gray-900 mb-2">
                        <i class="fas fa-tools mr-2"></i>Poster Generation Diagnostic
                    </h1>
                    <p class="text-gray-600">Checking and fixing all issues</p>
                </div>

                <!-- Success Messages -->
                <?php if (!empty($success)): ?>
                    <div class="mb-8">
                        <h2 class="text-xl font-bold text-green-900 mb-4">
                            <i class="fas fa-check-circle mr-2"></i>✓ Working Components
                        </h2>
                        <div class="space-y-2">
                            <?php foreach ($success as $msg): ?>
                                <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                                    <p class="text-green-800"><?= htmlspecialchars($msg) ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Error Messages -->
                <?php if (!empty($errors)): ?>
                    <div class="mb-8">
                        <h2 class="text-xl font-bold text-red-900 mb-4">
                            <i class="fas fa-exclamation-circle mr-2"></i>Issues Found
                        </h2>
                        <div class="space-y-4">
                            <?php foreach ($errors as $error): ?>
                                <div class="bg-red-50 border-2 border-red-200 rounded-lg p-6">
                                    <div class="flex items-start justify-between mb-2">
                                        <h3 class="font-bold text-red-900"><?= htmlspecialchars($error['issue']) ?></h3>
                                        <span class="inline-block bg-red-600 text-white px-3 py-1 rounded text-xs font-bold">
                                            <?= htmlspecialchars($error['severity']) ?>
                                        </span>
                                    </div>
                                    <p class="text-red-800 mb-3"><?= htmlspecialchars($error['solution']) ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Status Summary -->
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-6 mb-8">
                    <h2 class="text-lg font-bold text-blue-900 mb-4">
                        <i class="fas fa-info-circle mr-2"></i>Status Summary
                    </h2>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <p class="text-sm text-gray-600">Working:</p>
                            <p class="text-2xl font-bold text-green-600"><?= count($success) ?></p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">Issues:</p>
                            <p class="text-2xl font-bold text-red-600"><?= count($errors) ?></p>
                        </div>
                    </div>
                </div>

                <!-- Overall Status -->
                <?php if (empty($errors)): ?>
                    <div class="bg-green-50 border-2 border-green-200 rounded-lg p-8 text-center mb-8">
                        <div class="text-6xl text-green-600 mb-4">✓</div>
                        <h3 class="text-2xl font-bold text-green-900 mb-2">All Systems Go!</h3>
                        <p class="text-green-800 mb-6">Your poster generation is ready to use.</p>
                        <a href="<?= ADMIN_URL ?>services.php" class="inline-block bg-green-600 text-white px-6 py-3 rounded-lg hover:bg-green-700 transition font-bold">
                            <i class="fas fa-arrow-right mr-2"></i>Go to Services Manager
                        </a>
                    </div>
                <?php else: ?>
                    <div class="bg-yellow-50 border-2 border-yellow-200 rounded-lg p-8 text-center mb-8">
                        <div class="text-6xl text-yellow-600 mb-4">⚠</div>
                        <h3 class="text-2xl font-bold text-yellow-900 mb-2">Issues Need Fixing</h3>
                        <p class="text-yellow-800 mb-6">Please fix the issues above, then refresh this page.</p>
                        <button onclick="location.reload()" class="inline-block bg-yellow-600 text-white px-6 py-3 rounded-lg hover:bg-yellow-700 transition font-bold">
                            <i class="fas fa-sync mr-2"></i>Refresh & Check Again
                        </button>
                    </div>
                <?php endif; ?>

                <!-- Detailed Instructions -->
                <div class="bg-gray-50 border border-gray-200 rounded-lg p-6">
                    <h2 class="text-lg font-bold text-gray-900 mb-4">
                        <i class="fas fa-book mr-2"></i>Quick Fix Guide
                    </h2>

                    <?php if (!$gdEnabled): ?>
                        <div class="mb-6 pb-6 border-b">
                            <h3 class="font-bold text-gray-900 mb-2">1. Enable GD Library</h3>
                            <p class="text-gray-700 mb-3"><strong>Windows (XAMPP):</strong></p>
                            <ol class="list-decimal list-inside text-gray-700 space-y-1 ml-2">
                                <li>Open: <code class="bg-white px-2 py-1 rounded">C:\xampp\php\php.ini</code></li>
                                <li>Find: <code class="bg-white px-2 py-1 rounded">;extension=gd</code></li>
                                <li>Change to: <code class="bg-white px-2 py-1 rounded">extension=gd</code></li>
                                <li>Save and restart Apache</li>
                            </ol>
                            <p class="text-gray-700 mt-3"><strong>Linux:</strong></p>
                            <code class="block bg-white px-3 py-2 rounded mt-2">sudo phpenmod gd && sudo systemctl restart apache2</code>
                        </div>
                    <?php endif; ?>

                    <?php if (!is_dir($uploadDir) || !is_writable($uploadDir)): ?>
                        <div class="mb-6 pb-6 border-b">
                            <h3 class="font-bold text-gray-900 mb-2">2. Fix Upload Directory</h3>
                            <p class="text-gray-700 mb-3">Run these commands:</p>
                            <code class="block bg-white px-3 py-2 rounded">
                                mkdir -p <?= htmlspecialchars($uploadDir) ?><br>
                                chmod 755 <?= htmlspecialchars($uploadDir) ?>
                            </code>
                        </div>
                    <?php endif; ?>

                    <div>
                        <h3 class="font-bold text-gray-900 mb-2">3. Verify Everything Works</h3>
                        <p class="text-gray-700 mb-3">After fixing issues:</p>
                        <ol class="list-decimal list-inside text-gray-700 space-y-2">
                            <li>Refresh this page</li>
                            <li>All checks should pass</li>
                            <li>Go to Services Manager</li>
                            <li>Try generating a poster</li>
                        </ol>
                    </div>
                </div>

                <!-- Footer -->
                <div class="mt-8 pt-8 border-t text-center text-sm text-gray-600">
                    <p>Last checked: <?= date('Y-m-d H:i:s') ?></p>
                    <p>PHP Version: <?= phpversion() ?></p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
