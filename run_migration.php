<?php
/**
 * Database Migration Helper
 * Adds image columns to services table
 * Run this once to set up the feature
 */

require_once __DIR__ . '/config/config.php';

// Check if already logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: ' . ADMIN_URL . 'login.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();

$migrationDone = false;
$errors = [];
$messages = [];

// Check if columns already exist
$checkStmt = $db->query("SHOW COLUMNS FROM services LIKE 'image'");
$imageColumnExists = $checkStmt && $checkStmt->rowCount() > 0;

if ($imageColumnExists) {
    $messages[] = "✓ Image columns already exist - Migration already completed!";
    $migrationDone = true;
} else {
    // Run migration if requested
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['run_migration'])) {
        try {
            // Add image column
            $db->exec("ALTER TABLE services ADD COLUMN image VARCHAR(255) AFTER icon");
            $messages[] = "✓ Added 'image' column";
            
            // Add image_prompt column
            $db->exec("ALTER TABLE services ADD COLUMN image_prompt TEXT AFTER image");
            $messages[] = "✓ Added 'image_prompt' column";
            
            // Add image_generated_at column
            $db->exec("ALTER TABLE services ADD COLUMN image_generated_at DATETIME AFTER image_prompt");
            $messages[] = "✓ Added 'image_generated_at' column";
            
            // Create index
            $db->exec("CREATE INDEX idx_image ON services(image)");
            $messages[] = "✓ Created index on 'image' column";
            
            $migrationDone = true;
            $messages[] = "✓✓✓ Migration completed successfully!";
            
        } catch (Exception $e) {
            $errors[] = "Error during migration: " . $e->getMessage();
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Migration - Service Images</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <div class="min-h-screen py-12 px-4">
        <div class="max-w-2xl mx-auto">
            <div class="bg-white rounded-lg shadow-lg p-8">
                <div class="text-center mb-8">
                    <h1 class="text-3xl font-bold text-gray-900 mb-2">Database Migration</h1>
                    <p class="text-gray-600">Service Image Generation Setup</p>
                </div>

                <?php if (!empty($messages)): ?>
                    <div class="mb-6 space-y-2">
                        <?php foreach ($messages as $msg): ?>
                            <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                                <p class="text-green-800"><?= htmlspecialchars($msg) ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($errors)): ?>
                    <div class="mb-6 space-y-2">
                        <?php foreach ($errors as $error): ?>
                            <div class="bg-red-50 border border-red-200 rounded-lg p-4">
                                <p class="text-red-800"><i class="fas fa-exclamation-circle mr-2"></i><?= htmlspecialchars($error) ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="bg-blue-50 border border-blue-200 rounded-lg p-6 mb-8">
                    <h2 class="text-lg font-bold text-blue-900 mb-4">
                        <i class="fas fa-info-circle mr-2"></i>What This Does
                    </h2>
                    <ul class="space-y-2 text-blue-800">
                        <li><i class="fas fa-check mr-2"></i>Adds <code class="bg-white px-2 py-1 rounded">image</code> column to services table</li>
                        <li><i class="fas fa-check mr-2"></i>Adds <code class="bg-white px-2 py-1 rounded">image_prompt</code> column for AI data</li>
                        <li><i class="fas fa-check mr-2"></i>Adds <code class="bg-white px-2 py-1 rounded">image_generated_at</code> timestamp</li>
                        <li><i class="fas fa-check mr-2"></i>Creates database index for performance</li>
                    </ul>
                </div>

                <?php if (!$migrationDone): ?>
                    <form method="POST" class="mb-8">
                        <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-6 mb-6">
                            <h3 class="font-bold text-yellow-900 mb-2">
                                <i class="fas fa-warning mr-2"></i>Before You Continue
                            </h3>
                            <ul class="text-sm text-yellow-800 space-y-1">
                                <li>✓ Backup your database first</li>
                                <li>✓ This is a safe operation (only adds columns)</li>
                                <li>✓ No existing data will be deleted</li>
                            </ul>
                        </div>

                        <button type="submit" name="run_migration" value="1" class="w-full bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition font-bold text-lg">
                            <i class="fas fa-database mr-2"></i>Run Migration Now
                        </button>
                    </form>

                    <div class="text-center text-sm text-gray-600">
                        <p>Or run manually:</p>
                        <code class="block bg-gray-100 p-3 rounded mt-2 text-left overflow-x-auto">
                            mysql -u root -p portfolio_db &lt; database/add_service_image.sql
                        </code>
                    </div>
                <?php else: ?>
                    <div class="bg-green-50 border border-green-200 rounded-lg p-6 mb-8">
                        <h3 class="font-bold text-green-900 mb-2">
                            <i class="fas fa-check-circle mr-2"></i>Ready to Use!
                        </h3>
                        <p class="text-green-800 mb-4">You can now use the service image generation feature.</p>
                        <a href="<?= ADMIN_URL ?>services.php" class="inline-block bg-green-600 text-white px-6 py-2 rounded hover:bg-green-700 transition">
                            <i class="fas fa-arrow-right mr-2"></i>Go to Services Manager
                        </a>
                    </div>
                <?php endif; ?>

                <div class="mt-8 pt-8 border-t">
                    <h3 class="font-bold text-gray-900 mb-4">Status Check</h3>
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span>Image column:</span>
                            <span class="<?= $imageColumnExists ? 'text-green-600 font-bold' : 'text-red-600' ?>">
                                <?= $imageColumnExists ? '✓ Exists' : '✗ Missing' ?>
                            </span>
                        </div>
                        <div class="flex justify-between">
                            <span>Database:</span>
                            <span class="text-green-600 font-bold">✓ Connected</span>
                        </div>
                        <div class="flex justify-between">
                            <span>PHP Version:</span>
                            <span class="text-gray-700"><?= phpversion() ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
