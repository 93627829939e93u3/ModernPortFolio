<?php
/**
 * Check HTML Encoding Issues
 * Diagnoses double encoding problems in database
 */

require_once __DIR__ . '/config/config.php';

// Check if logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: ' . ADMIN_URL . 'login.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Get all skill categories
$stmt = $db->query("SELECT id, name FROM skill_categories LIMIT 10");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all skills
$stmt = $db->query("SELECT id, name FROM skills LIMIT 10");
$skills = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Check for encoding issues
$issues = [];
foreach ($categories as $cat) {
    if (strpos($cat['name'], '&amp;') !== false) {
        $issues[] = [
            'type' => 'Category',
            'id' => $cat['id'],
            'name' => $cat['name'],
            'issue' => 'Contains &amp; (double encoded)'
        ];
    }
}

foreach ($skills as $skill) {
    if (strpos($skill['name'], '&amp;') !== false) {
        $issues[] = [
            'type' => 'Skill',
            'id' => $skill['id'],
            'name' => $skill['name'],
            'issue' => 'Contains &amp; (double encoded)'
        ];
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Check Encoding</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <div class="min-h-screen py-12 px-4">
        <div class="max-w-4xl mx-auto">
            <div class="bg-white rounded-lg shadow-lg p-8">
                <h1 class="text-3xl font-bold text-gray-900 mb-8">
                    <i class="fas fa-search mr-2"></i>HTML Encoding Diagnostic
                </h1>

                <!-- Summary -->
                <div class="mb-8 p-6 rounded-lg bg-blue-50 border border-blue-200">
                    <h2 class="font-bold text-blue-900 mb-4">Summary</h2>
                    <div class="grid grid-cols-3 gap-4">
                        <div class="text-center">
                            <div class="text-3xl font-bold text-blue-600"><?= count($categories) ?></div>
                            <div class="text-sm text-blue-800">Categories Checked</div>
                        </div>
                        <div class="text-center">
                            <div class="text-3xl font-bold text-blue-600"><?= count($skills) ?></div>
                            <div class="text-sm text-blue-800">Skills Checked</div>
                        </div>
                        <div class="text-center">
                            <div class="text-3xl font-bold <?= empty($issues) ? 'text-green-600' : 'text-red-600' ?>">
                                <?= count($issues) ?>
                            </div>
                            <div class="text-sm <?= empty($issues) ? 'text-green-800' : 'text-red-800' ?>">
                                Issues Found
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Issues -->
                <?php if (!empty($issues)): ?>
                    <div class="mb-8">
                        <h2 class="font-bold text-lg text-red-900 mb-4">
                            <i class="fas fa-exclamation-circle mr-2"></i>Double Encoding Issues Found
                        </h2>
                        <div class="space-y-3">
                            <?php foreach ($issues as $issue): ?>
                                <div class="bg-red-50 border border-red-200 rounded-lg p-4">
                                    <p class="font-bold text-red-900"><?= $issue['type'] ?> #<?= $issue['id'] ?></p>
                                    <p class="text-red-800 text-sm mt-1">Stored as: <code><?= htmlspecialchars($issue['name']) ?></code></p>
                                    <p class="text-red-700 text-xs mt-1">Issue: <?= $issue['issue'] ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Fix Instructions -->
                    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-6 mb-8">
                        <h2 class="font-bold text-yellow-900 mb-4">
                            <i class="fas fa-wrench mr-2"></i>How to Fix
                        </h2>
                        <p class="text-yellow-800 mb-4">The data in the database contains &amp; instead of &. You need to fix it:</p>
                        <ol class="list-decimal list-inside text-yellow-800 space-y-2 ml-2">
                            <li>Go to phpMyAdmin</li>
                            <li>Select database: portfolio_db</li>
                            <li>Click SQL tab</li>
                            <li>Run this command:</li>
                        </ol>
                        <div class="bg-white p-4 rounded border border-yellow-300 mt-3 overflow-x-auto">
                            <code class="text-sm">UPDATE skill_categories SET name = REPLACE(name, '&amp;', '&') WHERE name LIKE '%&amp;%';</code>
                        </div>
                        <div class="bg-white p-4 rounded border border-yellow-300 mt-2 overflow-x-auto">
                            <code class="text-sm">UPDATE skills SET name = REPLACE(name, '&amp;', '&') WHERE name LIKE '%&amp;%';</code>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="bg-green-50 border-2 border-green-200 rounded-lg p-8 text-center">
                        <div class="text-6xl text-green-600 mb-4">✓</div>
                        <h3 class="text-2xl font-bold text-green-900 mb-2">No Encoding Issues Found!</h3>
                        <p class="text-green-800">All data is properly encoded in the database.</p>
                    </div>
                <?php endif; ?>

                <!-- Sample Data -->
                <div class="mt-8">
                    <h2 class="font-bold text-lg text-gray-900 mb-4">
                        <i class="fas fa-list mr-2"></i>Sample Data
                    </h2>
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse">
                            <thead>
                                <tr class="bg-gray-100">
                                    <th class="border border-gray-300 px-4 py-2 text-left">Type</th>
                                    <th class="border border-gray-300 px-4 py-2 text-left">ID</th>
                                    <th class="border border-gray-300 px-4 py-2 text-left">Name (Raw)</th>
                                    <th class="border border-gray-300 px-4 py-2 text-left">Name (Display)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($categories as $cat): ?>
                                    <tr>
                                        <td class="border border-gray-300 px-4 py-2">Category</td>
                                        <td class="border border-gray-300 px-4 py-2"><?= $cat['id'] ?></td>
                                        <td class="border border-gray-300 px-4 py-2 font-mono text-xs"><?= htmlspecialchars($cat['name']) ?></td>
                                        <td class="border border-gray-300 px-4 py-2"><?= $cat['name'] ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php foreach ($skills as $skill): ?>
                                    <tr>
                                        <td class="border border-gray-300 px-4 py-2">Skill</td>
                                        <td class="border border-gray-300 px-4 py-2"><?= $skill['id'] ?></td>
                                        <td class="border border-gray-300 px-4 py-2 font-mono text-xs"><?= htmlspecialchars($skill['name']) ?></td>
                                        <td class="border border-gray-300 px-4 py-2"><?= $skill['name'] ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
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
