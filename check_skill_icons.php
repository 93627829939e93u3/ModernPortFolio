<?php
/**
 * Check Skill Category Icons
 * Verifies icon files exist and displays them
 */

require_once __DIR__ . '/config/config.php';

// Check if logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: ' . ADMIN_URL . 'login.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Get all categories with icons
$stmt = $db->query("SELECT id, name, icon FROM skill_categories WHERE icon IS NOT NULL AND icon != '' ORDER BY id");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

$fileIssues = [];
$fontAwesomeIcons = [];
$uploadedIcons = [];

foreach ($categories as $cat) {
    if (strpos($cat['icon'], 'uploads/') === 0) {
        // It's an uploaded file
        $filePath = __DIR__ . '/' . $cat['icon'];
        $fileExists = file_exists($filePath);
        $fileSize = $fileExists ? filesize($filePath) : 0;
        
        $uploadedIcons[] = [
            'id' => $cat['id'],
            'name' => $cat['name'],
            'path' => $cat['icon'],
            'fullPath' => $filePath,
            'exists' => $fileExists,
            'size' => $fileSize,
            'url' => BASE_URL . $cat['icon']
        ];
        
        if (!$fileExists) {
            $fileIssues[] = "Missing file: {$cat['icon']} for category '{$cat['name']}'";
        }
    } else {
        // It's a Font Awesome icon
        $fontAwesomeIcons[] = [
            'id' => $cat['id'],
            'name' => $cat['name'],
            'icon' => $cat['icon']
        ];
    }
}

// Check upload directory
$uploadDir = __DIR__ . '/uploads/skill-icons/';
$uploadDirExists = is_dir($uploadDir);
$uploadDirWritable = $uploadDirExists && is_writable($uploadDir);

// List files in upload directory
$uploadedFiles = [];
if ($uploadDirExists) {
    $files = scandir($uploadDir);
    foreach ($files as $file) {
        if ($file !== '.' && $file !== '..') {
            $uploadedFiles[] = [
                'name' => $file,
                'size' => filesize($uploadDir . $file),
                'path' => 'uploads/skill-icons/' . $file
            ];
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Check Skill Icons</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <div class="min-h-screen py-12 px-4">
        <div class="max-w-6xl mx-auto">
            <div class="bg-white rounded-lg shadow-lg p-8">
                <h1 class="text-3xl font-bold text-gray-900 mb-8">
                    <i class="fas fa-icons mr-2"></i>Skill Category Icons Diagnostic
                </h1>

                <!-- Upload Directory Status -->
                <div class="mb-8 p-6 rounded-lg <?= $uploadDirExists ? 'bg-green-50 border border-green-200' : 'bg-red-50 border border-red-200' ?>">
                    <h2 class="font-bold text-lg mb-2 <?= $uploadDirExists ? 'text-green-900' : 'text-red-900' ?>">
                        <i class="fas <?= $uploadDirExists ? 'fa-check-circle text-green-600' : 'fa-times-circle text-red-600' ?> mr-2"></i>
                        Upload Directory
                    </h2>
                    <p class="<?= $uploadDirExists ? 'text-green-800' : 'text-red-800' ?>">
                        <?= $uploadDirExists ? '✓ Directory exists' : '✗ Directory missing' ?>
                    </p>
                    <p class="text-sm mt-1 <?= $uploadDirWritable ? 'text-green-700' : 'text-yellow-700' ?>">
                        <?= $uploadDirWritable ? '✓ Writable' : '⚠ Not writable' ?>
                    </p>
                </div>

                <!-- Issues -->
                <?php if (!empty($fileIssues)): ?>
                    <div class="mb-8">
                        <h2 class="font-bold text-lg text-red-900 mb-4">
                            <i class="fas fa-exclamation-circle mr-2"></i>Issues Found
                        </h2>
                        <div class="space-y-2">
                            <?php foreach ($fileIssues as $issue): ?>
                                <div class="bg-red-50 border border-red-200 rounded-lg p-3">
                                    <p class="text-red-800 text-sm"><?= htmlspecialchars($issue) ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Font Awesome Icons -->
                <?php if (!empty($fontAwesomeIcons)): ?>
                    <div class="mb-8">
                        <h2 class="font-bold text-lg text-gray-900 mb-4">
                            <i class="fas fa-icons mr-2"></i>Font Awesome Icons (<?= count($fontAwesomeIcons) ?>)
                        </h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <?php foreach ($fontAwesomeIcons as $icon): ?>
                                <div class="border rounded-lg p-4 flex items-center">
                                    <i class="<?= htmlspecialchars($icon['icon']) ?> text-3xl text-blue-600 mr-4"></i>
                                    <div>
                                        <p class="font-bold text-gray-900"><?= htmlspecialchars($icon['name']) ?></p>
                                        <p class="text-xs text-gray-600"><?= htmlspecialchars($icon['icon']) ?></p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Uploaded Icons -->
                <?php if (!empty($uploadedIcons)): ?>
                    <div class="mb-8">
                        <h2 class="font-bold text-lg text-gray-900 mb-4">
                            <i class="fas fa-image mr-2"></i>Uploaded Icons (<?= count($uploadedIcons) ?>)
                        </h2>
                        <div class="space-y-4">
                            <?php foreach ($uploadedIcons as $icon): ?>
                                <div class="border rounded-lg p-4 <?= $icon['exists'] ? 'bg-green-50 border-green-200' : 'bg-red-50 border-red-200' ?>">
                                    <div class="flex items-start justify-between">
                                        <div class="flex-1">
                                            <h3 class="font-bold text-gray-900"><?= htmlspecialchars($icon['name']) ?></h3>
                                            <p class="text-sm text-gray-600 mt-1">Path: <?= htmlspecialchars($icon['path']) ?></p>
                                            <p class="text-sm text-gray-600">Full: <?= htmlspecialchars($icon['fullPath']) ?></p>
                                            <p class="text-sm text-gray-600">Size: <?= $icon['size'] > 0 ? number_format($icon['size']) . ' bytes' : 'N/A' ?></p>
                                            <p class="text-sm mt-2">
                                                <?php if ($icon['exists']): ?>
                                                    <span class="text-green-700 font-bold">✓ File exists</span>
                                                <?php else: ?>
                                                    <span class="text-red-700 font-bold">✗ File missing</span>
                                                <?php endif; ?>
                                            </p>
                                        </div>
                                        <div class="ml-4">
                                            <?php if ($icon['exists']): ?>
                                                <img src="<?= htmlspecialchars($icon['url']) ?>" alt="<?= htmlspecialchars($icon['name']) ?>" class="w-16 h-16 object-cover rounded border border-gray-300" onerror="this.innerHTML='<span class=\"text-red-600\">✗</span>'">
                                            <?php else: ?>
                                                <div class="w-16 h-16 bg-red-100 rounded border border-red-300 flex items-center justify-center">
                                                    <span class="text-red-600 text-2xl">✗</span>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Files in Upload Directory -->
                <?php if (!empty($uploadedFiles)): ?>
                    <div class="mb-8">
                        <h2 class="font-bold text-lg text-gray-900 mb-4">
                            <i class="fas fa-folder mr-2"></i>Files in uploads/skill-icons/ (<?= count($uploadedFiles) ?>)
                        </h2>
                        <div class="overflow-x-auto">
                            <table class="w-full border-collapse">
                                <thead>
                                    <tr class="bg-gray-100">
                                        <th class="border border-gray-300 px-4 py-2 text-left">Filename</th>
                                        <th class="border border-gray-300 px-4 py-2 text-left">Size</th>
                                        <th class="border border-gray-300 px-4 py-2 text-left">Preview</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($uploadedFiles as $file): ?>
                                        <tr>
                                            <td class="border border-gray-300 px-4 py-2 font-mono text-sm"><?= htmlspecialchars($file['name']) ?></td>
                                            <td class="border border-gray-300 px-4 py-2"><?= number_format($file['size']) ?> bytes</td>
                                            <td class="border border-gray-300 px-4 py-2">
                                                <img src="<?= BASE_URL . htmlspecialchars($file['path']) ?>" alt="<?= htmlspecialchars($file['name']) ?>" class="h-8 w-8 object-cover rounded" onerror="this.style.display='none'">
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Summary -->
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-6">
                    <h2 class="font-bold text-blue-900 mb-4">Summary</h2>
                    <ul class="text-blue-800 space-y-2 ml-4">
                        <li>✓ Total categories: <?= count($categories) ?></li>
                        <li>✓ Font Awesome icons: <?= count($fontAwesomeIcons) ?></li>
                        <li>✓ Uploaded icons: <?= count($uploadedIcons) ?></li>
                        <li>✓ Files in directory: <?= count($uploadedFiles) ?></li>
                        <?php if (!empty($fileIssues)): ?>
                            <li class="text-red-700">✗ Missing files: <?= count($fileIssues) ?></li>
                        <?php endif; ?>
                    </ul>
                </div>

                <!-- Action Buttons -->
                <div class="mt-8 flex justify-center space-x-4">
                    <a href="<?= ADMIN_URL ?>skills.php" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 font-bold">
                        <i class="fas fa-arrow-right mr-2"></i>Go to Skills Manager
                    </a>
                    <a href="javascript:location.reload()" class="bg-gray-600 text-white px-6 py-3 rounded-lg hover:bg-gray-700 font-bold">
                        <i class="fas fa-sync mr-2"></i>Refresh
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
