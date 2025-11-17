<?php
/**
 * Add Default Icons to Skill Categories
 * Assigns Font Awesome icons to existing categories
 */

require_once __DIR__ . '/config/config.php';

// Check if logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: ' . ADMIN_URL . 'login.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();

$messages = [];
$errors = [];

// Default icon mapping
$defaultIcons = [
    'web' => 'fas fa-globe',
    'web development' => 'fas fa-globe',
    'frontend' => 'fas fa-code',
    'backend' => 'fas fa-server',
    'database' => 'fas fa-database',
    'design' => 'fas fa-palette',
    'ui' => 'fas fa-paint-brush',
    'ux' => 'fas fa-mouse',
    'mobile' => 'fas fa-mobile-alt',
    'app' => 'fas fa-mobile-alt',
    'devops' => 'fas fa-cogs',
    'cloud' => 'fas fa-cloud',
    'security' => 'fas fa-shield-alt',
    'testing' => 'fas fa-flask',
    'api' => 'fas fa-plug',
    'rest' => 'fas fa-plug',
    'graphql' => 'fas fa-project-diagram',
    'python' => 'fas fa-snake',
    'javascript' => 'fas fa-js-square',
    'php' => 'fas fa-code',
    'java' => 'fas fa-coffee',
    'c++' => 'fas fa-plus',
    'react' => 'fas fa-react',
    'vue' => 'fas fa-vuejs',
    'angular' => 'fas fa-angular',
    'node' => 'fas fa-node-js',
    'express' => 'fas fa-server',
    'laravel' => 'fas fa-laravel',
    'wordpress' => 'fas fa-wordpress',
    'git' => 'fas fa-git-alt',
    'docker' => 'fas fa-docker',
    'kubernetes' => 'fas fa-cube',
    'aws' => 'fas fa-amazon',
    'azure' => 'fas fa-microsoft',
    'gcp' => 'fas fa-google',
    'linux' => 'fas fa-linux',
    'windows' => 'fas fa-windows',
    'macos' => 'fas fa-apple',
    'html' => 'fas fa-html5',
    'css' => 'fas fa-css3-alt',
    'sass' => 'fas fa-sass',
    'bootstrap' => 'fas fa-bootstrap',
    'tailwind' => 'fas fa-wind',
    'figma' => 'fas fa-figma',
    'photoshop' => 'fas fa-image',
    'illustrator' => 'fas fa-pen-fancy',
];

// Get all categories
$stmt = $db->query("SELECT id, name, icon FROM skill_categories ORDER BY id");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

$updated = 0;
$skipped = 0;

foreach ($categories as $category) {
    // Skip if already has an icon
    if (!empty($category['icon'])) {
        $skipped++;
        $messages[] = "⊘ Skipped: '{$category['name']}' (already has icon)";
        continue;
    }
    
    // Find matching icon
    $categoryName = strtolower($category['name']);
    $icon = null;
    
    // Exact match
    if (isset($defaultIcons[$categoryName])) {
        $icon = $defaultIcons[$categoryName];
    } else {
        // Partial match
        foreach ($defaultIcons as $key => $value) {
            if (strpos($categoryName, $key) !== false || strpos($key, $categoryName) !== false) {
                $icon = $value;
                break;
            }
        }
    }
    
    // Default icon if no match
    if (!$icon) {
        $icon = 'fas fa-star';
    }
    
    // Update database
    try {
        $updateStmt = $db->prepare("UPDATE skill_categories SET icon = ? WHERE id = ?");
        $updateStmt->execute([$icon, $category['id']]);
        $updated++;
        $messages[] = "✓ Updated: '{$category['name']}' → {$icon}";
    } catch (Exception $e) {
        $errors[] = "✗ Error updating '{$category['name']}': " . $e->getMessage();
    }
}

// Verify updates
$verifyStmt = $db->query("SELECT COUNT(*) as total, SUM(CASE WHEN icon IS NOT NULL THEN 1 ELSE 0 END) as with_icon FROM skill_categories");
$verify = $verifyStmt->fetch(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Default Skill Icons</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <div class="min-h-screen py-12 px-4">
        <div class="max-w-4xl mx-auto">
            <div class="bg-white rounded-lg shadow-lg p-8">
                <h1 class="text-3xl font-bold text-gray-900 mb-8">
                    <i class="fas fa-icons mr-2"></i>Add Default Skill Category Icons
                </h1>

                <!-- Summary -->
                <div class="mb-8 p-6 rounded-lg bg-blue-50 border border-blue-200">
                    <h2 class="font-bold text-blue-900 mb-4">Summary</h2>
                    <div class="grid grid-cols-3 gap-4">
                        <div class="text-center">
                            <div class="text-3xl font-bold text-blue-600"><?= $verify['total'] ?></div>
                            <div class="text-sm text-blue-800">Total Categories</div>
                        </div>
                        <div class="text-center">
                            <div class="text-3xl font-bold text-green-600"><?= $updated ?></div>
                            <div class="text-sm text-green-800">Updated</div>
                        </div>
                        <div class="text-center">
                            <div class="text-3xl font-bold text-yellow-600"><?= $skipped ?></div>
                            <div class="text-sm text-yellow-800">Already Have Icons</div>
                        </div>
                    </div>
                </div>

                <!-- Messages -->
                <?php if (!empty($messages)): ?>
                    <div class="mb-8">
                        <h2 class="font-bold text-lg text-gray-900 mb-4">
                            <i class="fas fa-list mr-2"></i>Updates Applied
                        </h2>
                        <div class="space-y-2 max-h-96 overflow-y-auto">
                            <?php foreach ($messages as $msg): ?>
                                <div class="bg-green-50 border border-green-200 rounded-lg p-3">
                                    <p class="text-green-800 text-sm font-mono"><?= htmlspecialchars($msg) ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Errors -->
                <?php if (!empty($errors)): ?>
                    <div class="mb-8">
                        <h2 class="font-bold text-lg text-red-900 mb-4">
                            <i class="fas fa-exclamation-circle mr-2"></i>Errors
                        </h2>
                        <div class="space-y-2">
                            <?php foreach ($errors as $error): ?>
                                <div class="bg-red-50 border border-red-200 rounded-lg p-3">
                                    <p class="text-red-800 text-sm"><?= htmlspecialchars($error) ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Status -->
                <?php if ($updated > 0 && empty($errors)): ?>
                    <div class="bg-green-50 border-2 border-green-200 rounded-lg p-8 text-center mb-8">
                        <div class="text-6xl text-green-600 mb-4">✓</div>
                        <h3 class="text-2xl font-bold text-green-900 mb-2">Icons Added Successfully!</h3>
                        <p class="text-green-800 mb-6"><?= $updated ?> categories now have default icons.</p>
                    </div>
                <?php elseif ($skipped > 0 && $updated === 0): ?>
                    <div class="bg-yellow-50 border-2 border-yellow-200 rounded-lg p-8 text-center mb-8">
                        <div class="text-6xl text-yellow-600 mb-4">⊘</div>
                        <h3 class="text-2xl font-bold text-yellow-900 mb-2">All Categories Already Have Icons</h3>
                        <p class="text-yellow-800 mb-6">No updates were needed.</p>
                    </div>
                <?php endif; ?>

                <!-- Icon Preview -->
                <div class="mb-8">
                    <h2 class="font-bold text-lg text-gray-900 mb-4">
                        <i class="fas fa-eye mr-2"></i>Icon Preview
                    </h2>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                        <div class="text-center p-4 bg-gray-50 rounded-lg">
                            <i class="fas fa-globe text-3xl text-blue-600 mb-2"></i>
                            <p class="text-xs text-gray-600">Web</p>
                        </div>
                        <div class="text-center p-4 bg-gray-50 rounded-lg">
                            <i class="fas fa-code text-3xl text-green-600 mb-2"></i>
                            <p class="text-xs text-gray-600">Code</p>
                        </div>
                        <div class="text-center p-4 bg-gray-50 rounded-lg">
                            <i class="fas fa-database text-3xl text-purple-600 mb-2"></i>
                            <p class="text-xs text-gray-600">Database</p>
                        </div>
                        <div class="text-center p-4 bg-gray-50 rounded-lg">
                            <i class="fas fa-palette text-3xl text-pink-600 mb-2"></i>
                            <p class="text-xs text-gray-600">Design</p>
                        </div>
                        <div class="text-center p-4 bg-gray-50 rounded-lg">
                            <i class="fas fa-mobile-alt text-3xl text-indigo-600 mb-2"></i>
                            <p class="text-xs text-gray-600">Mobile</p>
                        </div>
                        <div class="text-center p-4 bg-gray-50 rounded-lg">
                            <i class="fas fa-cogs text-3xl text-gray-600 mb-2"></i>
                            <p class="text-xs text-gray-600">DevOps</p>
                        </div>
                        <div class="text-center p-4 bg-gray-50 rounded-lg">
                            <i class="fas fa-cloud text-3xl text-cyan-600 mb-2"></i>
                            <p class="text-xs text-gray-600">Cloud</p>
                        </div>
                        <div class="text-center p-4 bg-gray-50 rounded-lg">
                            <i class="fas fa-shield-alt text-3xl text-red-600 mb-2"></i>
                            <p class="text-xs text-gray-600">Security</p>
                        </div>
                    </div>
                </div>

                <!-- Next Steps -->
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-6">
                    <h2 class="font-bold text-blue-900 mb-4">
                        <i class="fas fa-arrow-right mr-2"></i>Next Steps
                    </h2>
                    <ol class="list-decimal list-inside text-blue-800 space-y-2 ml-2">
                        <li>Go to <strong>Admin → Skills Manager</strong></li>
                        <li>You should now see icons next to category names</li>
                        <li>You can edit categories to change their icons</li>
                        <li>Upload custom PNG/SVG icons if desired</li>
                    </ol>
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
