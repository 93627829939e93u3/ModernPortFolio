<?php
/**
 * Service Image Generation - Setup Verification Script
 * Run this to verify all components are properly configured
 */

require_once __DIR__ . '/config/config.php';

$checks = [];
$allPassed = true;

// Check 1: GD Library
$gdEnabled = extension_loaded('gd');
$checks['GD Library'] = [
    'status' => $gdEnabled ? '✓ PASS' : '✗ FAIL',
    'message' => $gdEnabled ? 'GD library is enabled' : 'GD library is NOT enabled - Enable in php.ini',
    'passed' => $gdEnabled
];
if (!$gdEnabled) $allPassed = false;

// Check 2: Database Connection
try {
    $database = new Database();
    $db = $database->getConnection();
    $checks['Database Connection'] = [
        'status' => '✓ PASS',
        'message' => 'Database connection successful',
        'passed' => true
    ];
} catch (Exception $e) {
    $checks['Database Connection'] = [
        'status' => '✗ FAIL',
        'message' => 'Database connection failed: ' . $e->getMessage(),
        'passed' => false
    ];
    $allPassed = false;
}

// Check 3: Services Table Columns
if (isset($db)) {
    try {
        $stmt = $db->prepare("DESCRIBE services");
        $stmt->execute();
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
        
        $hasImage = in_array('image', $columns);
        $hasPrompt = in_array('image_prompt', $columns);
        $hasTimestamp = in_array('image_generated_at', $columns);
        
        $allColumnsExist = $hasImage && $hasPrompt && $hasTimestamp;
        
        $checks['Database Columns'] = [
            'status' => $allColumnsExist ? '✓ PASS' : '✗ FAIL',
            'message' => $allColumnsExist 
                ? 'All required columns exist (image, image_prompt, image_generated_at)'
                : 'Missing columns: ' . 
                  (!$hasImage ? 'image ' : '') .
                  (!$hasPrompt ? 'image_prompt ' : '') .
                  (!$hasTimestamp ? 'image_generated_at' : ''),
            'passed' => $allColumnsExist
        ];
        if (!$allColumnsExist) $allPassed = false;
    } catch (Exception $e) {
        $checks['Database Columns'] = [
            'status' => '✗ FAIL',
            'message' => 'Could not check columns: ' . $e->getMessage(),
            'passed' => false
        ];
        $allPassed = false;
    }
}

// Check 4: Upload Directory
$uploadDir = SERVICE_UPLOAD;
$uploadDirExists = is_dir($uploadDir);
$uploadDirWritable = $uploadDirExists && is_writable($uploadDir);

$checks['Upload Directory'] = [
    'status' => $uploadDirWritable ? '✓ PASS' : '✗ FAIL',
    'message' => $uploadDirWritable 
        ? 'Upload directory exists and is writable: ' . $uploadDir
        : ($uploadDirExists 
            ? 'Upload directory exists but is NOT writable: ' . $uploadDir
            : 'Upload directory does NOT exist: ' . $uploadDir),
    'passed' => $uploadDirWritable
];
if (!$uploadDirWritable) $allPassed = false;

// Check 5: API Endpoint File
$apiFile = __DIR__ . '/admin/api/generate_service_image.php';
$apiFileExists = file_exists($apiFile);

$checks['API Endpoint'] = [
    'status' => $apiFileExists ? '✓ PASS' : '✗ FAIL',
    'message' => $apiFileExists 
        ? 'API endpoint file exists: ' . $apiFile
        : 'API endpoint file NOT found: ' . $apiFile,
    'passed' => $apiFileExists
];
if (!$apiFileExists) $allPassed = false;

// Check 6: Admin Services File
$adminFile = __DIR__ . '/admin/services.php';
$adminFileExists = file_exists($adminFile);

$checks['Admin Services Page'] = [
    'status' => $adminFileExists ? '✓ PASS' : '✗ FAIL',
    'message' => $adminFileExists 
        ? 'Admin services page exists: ' . $adminFile
        : 'Admin services page NOT found: ' . $adminFile,
    'passed' => $adminFileExists
];
if (!$adminFileExists) $allPassed = false;

// Check 7: Frontend Services File
$frontendFile = __DIR__ . '/services.php';
$frontendFileExists = file_exists($frontendFile);

$checks['Frontend Services Page'] = [
    'status' => $frontendFileExists ? '✓ PASS' : '✗ FAIL',
    'message' => $frontendFileExists 
        ? 'Frontend services page exists: ' . $frontendFile
        : 'Frontend services page NOT found: ' . $frontendFile,
    'passed' => $frontendFileExists
];
if (!$frontendFileExists) $allPassed = false;

// Check 8: Image Files
if ($uploadDirExists) {
    $imageFiles = glob($uploadDir . 'service_*.jpg');
    $imageCount = count($imageFiles);
    
    $checks['Generated Images'] = [
        'status' => $imageCount > 0 ? '✓ PASS' : '⚠ INFO',
        'message' => $imageCount > 0 
            ? 'Found ' . $imageCount . ' generated image(s)'
            : 'No generated images found yet (this is normal for new setup)',
        'passed' => true
    ];
}

// Check 9: PHP Version
$phpVersion = phpversion();
$phpOk = version_compare($phpVersion, '7.0.0', '>=');

$checks['PHP Version'] = [
    'status' => $phpOk ? '✓ PASS' : '✗ FAIL',
    'message' => 'PHP ' . $phpVersion . ($phpOk ? ' (OK)' : ' (Requires 7.0+)'),
    'passed' => $phpOk
];
if (!$phpOk) $allPassed = false;

// Check 10: File Permissions
if ($uploadDirExists) {
    $perms = substr(sprintf('%o', fileperms($uploadDir)), -4);
    $permsOk = in_array($perms, ['0755', '0775', '0777']);
    
    $checks['Directory Permissions'] = [
        'status' => $permsOk ? '✓ PASS' : '⚠ WARN',
        'message' => 'Upload directory permissions: ' . $perms . ($permsOk ? ' (OK)' : ' (Should be 755)'),
        'passed' => $permsOk
    ];
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Service Image Generation - Setup Verification</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <div class="min-h-screen py-12 px-4">
        <div class="max-w-4xl mx-auto">
            <div class="bg-white rounded-lg shadow-lg p-8">
                <div class="flex items-center justify-between mb-8">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900">Service Image Generation</h1>
                        <p class="text-gray-600 mt-2">Setup Verification</p>
                    </div>
                    <div class="text-center">
                        <?php if ($allPassed): ?>
                            <div class="text-6xl text-green-500 mb-2">✓</div>
                            <p class="text-lg font-bold text-green-600">All Checks Passed!</p>
                        <?php else: ?>
                            <div class="text-6xl text-red-500 mb-2">✗</div>
                            <p class="text-lg font-bold text-red-600">Some Checks Failed</p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="space-y-4">
                    <?php foreach ($checks as $name => $check): ?>
                        <div class="border rounded-lg p-4 <?= $check['passed'] ? 'bg-green-50 border-green-200' : 'bg-red-50 border-red-200' ?>">
                            <div class="flex items-start justify-between">
                                <div class="flex-1">
                                    <h3 class="font-bold text-gray-900"><?= htmlspecialchars($name) ?></h3>
                                    <p class="text-sm text-gray-600 mt-1"><?= htmlspecialchars($check['message']) ?></p>
                                </div>
                                <div class="ml-4 text-2xl <?= $check['passed'] ? 'text-green-500' : 'text-red-500' ?>">
                                    <?= $check['status'] ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="mt-8 pt-8 border-t">
                    <h2 class="text-xl font-bold text-gray-900 mb-4">Next Steps</h2>
                    
                    <?php if ($allPassed): ?>
                        <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                            <p class="text-green-800">
                                <i class="fas fa-check-circle mr-2"></i>
                                Your setup is complete! You can now:
                            </p>
                            <ul class="mt-3 ml-6 space-y-2 text-green-800">
                                <li><i class="fas fa-arrow-right mr-2"></i>Go to Admin Panel → Services Manager</li>
                                <li><i class="fas fa-arrow-right mr-2"></i>Click "AI Image" button to generate posters</li>
                                <li><i class="fas fa-arrow-right mr-2"></i>Upload custom images for services</li>
                                <li><i class="fas fa-arrow-right mr-2"></i>View services on the frontend</li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <div class="bg-red-50 border border-red-200 rounded-lg p-4">
                            <p class="text-red-800">
                                <i class="fas fa-exclamation-circle mr-2"></i>
                                Please fix the failed checks above before using the feature.
                            </p>
                            <div class="mt-4 space-y-3">
                                <?php if (!$gdEnabled): ?>
                                    <div class="bg-white p-3 rounded border border-red-200">
                                        <p class="font-bold text-red-800">Enable GD Library:</p>
                                        <p class="text-sm text-gray-700 mt-1">Edit php.ini and uncomment: <code>extension=gd</code></p>
                                        <p class="text-sm text-gray-700">Then restart Apache</p>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if (!$uploadDirWritable): ?>
                                    <div class="bg-white p-3 rounded border border-red-200">
                                        <p class="font-bold text-red-800">Fix Upload Directory:</p>
                                        <p class="text-sm text-gray-700 mt-1">Run these commands:</p>
                                        <code class="block text-xs bg-gray-100 p-2 mt-1 rounded">
                                            mkdir -p uploads/services/<br>
                                            chmod 755 uploads/services/
                                        </code>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if (!$apiFileExists): ?>
                                    <div class="bg-white p-3 rounded border border-red-200">
                                        <p class="font-bold text-red-800">Missing API Endpoint:</p>
                                        <p class="text-sm text-gray-700 mt-1">File not found: /admin/api/generate_service_image.php</p>
                                        <p class="text-sm text-gray-700">Please ensure all files were deployed correctly</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="mt-8 pt-8 border-t">
                    <h2 class="text-xl font-bold text-gray-900 mb-4">System Information</h2>
                    <div class="bg-gray-50 rounded-lg p-4 space-y-2 text-sm">
                        <p><strong>PHP Version:</strong> <?= phpversion() ?></p>
                        <p><strong>Server Software:</strong> <?= $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown' ?></p>
                        <p><strong>Operating System:</strong> <?= php_uname('s') ?></p>
                        <p><strong>Upload Directory:</strong> <?= SERVICE_UPLOAD ?></p>
                        <p><strong>Base URL:</strong> <?= BASE_URL ?></p>
                    </div>
                </div>

                <div class="mt-8 text-center">
                    <a href="<?= BASE_URL ?>admin/services.php" class="inline-block bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition">
                        <i class="fas fa-arrow-right mr-2"></i>Go to Services Manager
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
