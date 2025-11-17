<?php
/**
 * Check Skill Categories Table Columns
 */

require_once __DIR__ . '/config/config.php';

// Check if logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: ' . ADMIN_URL . 'login.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Get all columns from skill_categories table
$stmt = $db->query("SHOW COLUMNS FROM skill_categories");
$columns = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Check if icon column exists
$iconExists = false;
foreach ($columns as $col) {
    if ($col['Field'] === 'icon') {
        $iconExists = true;
        break;
    }
}

// Get sample data
$dataStmt = $db->query("SELECT * FROM skill_categories LIMIT 5");
$categories = $dataStmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Check Skill Columns</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <div class="min-h-screen py-12 px-4">
        <div class="max-w-4xl mx-auto">
            <div class="bg-white rounded-lg shadow-lg p-8">
                <h1 class="text-3xl font-bold text-gray-900 mb-8">
                    <i class="fas fa-database mr-2"></i>Skill Categories Table Check
                </h1>

                <!-- Icon Column Status -->
                <div class="mb-8 p-6 rounded-lg <?= $iconExists ? 'bg-green-50 border border-green-200' : 'bg-red-50 border border-red-200' ?>">
                    <h2 class="font-bold text-lg mb-2 <?= $iconExists ? 'text-green-900' : 'text-red-900' ?>">
                        <i class="fas <?= $iconExists ? 'fa-check-circle text-green-600' : 'fa-times-circle text-red-600' ?> mr-2"></i>
                        Icon Column Status
                    </h2>
                    <p class="<?= $iconExists ? 'text-green-800' : 'text-red-800' ?>">
                        <?= $iconExists ? '✓ Icon column EXISTS' : '✗ Icon column MISSING' ?>
                    </p>
                </div>

                <!-- All Columns -->
                <div class="mb-8">
                    <h2 class="font-bold text-lg text-gray-900 mb-4">
                        <i class="fas fa-columns mr-2"></i>All Columns in skill_categories Table
                    </h2>
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse">
                            <thead>
                                <tr class="bg-gray-100">
                                    <th class="border border-gray-300 px-4 py-2 text-left">Column Name</th>
                                    <th class="border border-gray-300 px-4 py-2 text-left">Type</th>
                                    <th class="border border-gray-300 px-4 py-2 text-left">Null</th>
                                    <th class="border border-gray-300 px-4 py-2 text-left">Default</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($columns as $col): ?>
                                    <tr class="<?= $col['Field'] === 'icon' ? 'bg-green-50' : '' ?>">
                                        <td class="border border-gray-300 px-4 py-2 font-mono">
                                            <?= htmlspecialchars($col['Field']) ?>
                                            <?php if ($col['Field'] === 'icon'): ?>
                                                <span class="ml-2 text-green-600 font-bold">✓ NEW</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($col['Type']) ?></td>
                                        <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($col['Null']) ?></td>
                                        <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($col['Default'] ?? 'NULL') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Sample Data -->
                <div class="mb-8">
                    <h2 class="font-bold text-lg text-gray-900 mb-4">
                        <i class="fas fa-list mr-2"></i>Sample Data (First 5 Categories)
                    </h2>
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse">
                            <thead>
                                <tr class="bg-gray-100">
                                    <th class="border border-gray-300 px-4 py-2 text-left">ID</th>
                                    <th class="border border-gray-300 px-4 py-2 text-left">Name</th>
                                    <th class="border border-gray-300 px-4 py-2 text-left">Icon</th>
                                    <th class="border border-gray-300 px-4 py-2 text-left">Display Order</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($categories as $cat): ?>
                                    <tr>
                                        <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($cat['id']) ?></td>
                                        <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($cat['name']) ?></td>
                                        <td class="border border-gray-300 px-4 py-2">
                                            <?php if (!empty($cat['icon'])): ?>
                                                <span class="bg-green-100 text-green-800 px-2 py-1 rounded text-sm">
                                                    <?= htmlspecialchars(substr($cat['icon'], 0, 30)) ?>...
                                                </span>
                                            <?php else: ?>
                                                <span class="text-gray-500">NULL</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($cat['display_order']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Status -->
                <?php if ($iconExists): ?>
                    <div class="bg-green-50 border-2 border-green-200 rounded-lg p-8 text-center">
                        <div class="text-6xl text-green-600 mb-4">✓</div>
                        <h3 class="text-2xl font-bold text-green-900 mb-2">Icon Column Added!</h3>
                        <p class="text-green-800 mb-6">The icon column has been successfully added to the database.</p>
                        <a href="<?= ADMIN_URL ?>skills.php" class="inline-block bg-green-600 text-white px-6 py-3 rounded-lg hover:bg-green-700">
                            <i class="fas fa-arrow-right mr-2"></i>Go to Skills Manager
                        </a>
                    </div>
                <?php else: ?>
                    <div class="bg-red-50 border-2 border-red-200 rounded-lg p-8 text-center">
                        <div class="text-6xl text-red-600 mb-4">✗</div>
                        <h3 class="text-2xl font-bold text-red-900 mb-2">Icon Column Missing!</h3>
                        <p class="text-red-800 mb-6">The icon column has NOT been added to the database.</p>
                        <a href="<?= BASE_URL ?>apply_skill_migration.php" class="inline-block bg-red-600 text-white px-6 py-3 rounded-lg hover:bg-red-700">
                            <i class="fas fa-sync mr-2"></i>Run Migration Now
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
