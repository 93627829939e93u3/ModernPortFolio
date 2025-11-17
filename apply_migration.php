<?php
/**
 * Apply Database Migration
 * Adds image columns to services table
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

// Check if columns already exist
$checkStmt = $db->query("SHOW COLUMNS FROM services LIKE 'image'");
$imageExists = $checkStmt && $checkStmt->rowCount() > 0;

if ($imageExists) {
    $messages[] = "✓ Image columns already exist";
} else {
    // Run migration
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
        
        $messages[] = "✓✓✓ Migration completed successfully!";
        
    } catch (Exception $e) {
        $errors[] = "Error: " . $e->getMessage();
    }
}

// Verify columns exist
$verifyStmt = $db->query("SHOW COLUMNS FROM services");
$columns = $verifyStmt->fetchAll(PDO::FETCH_COLUMN, 0);

$hasImage = in_array('image', $columns);
$hasPrompt = in_array('image_prompt', $columns);
$hasTimestamp = in_array('image_generated_at', $columns);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apply Migration</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <div class="min-h-screen py-12 px-4">
        <div class="max-w-2xl mx-auto">
            <div class="bg-white rounded-lg shadow-lg p-8">
                <h1 class="text-3xl font-bold text-gray-900 mb-8">
                    <i class="fas fa-database mr-2"></i>Apply Database Migration
                </h1>

                <!-- Messages -->
                <?php if (!empty($messages)): ?>
                    <div class="mb-6 space-y-2">
                        <?php foreach ($messages as $msg): ?>
                            <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                                <p class="text-green-800"><?= htmlspecialchars($msg) ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Errors -->
                <?php if (!empty($errors)): ?>
                    <div class="mb-6 space-y-2">
                        <?php foreach ($errors as $error): ?>
                            <div class="bg-red-50 border border-red-200 rounded-lg p-4">
                                <p class="text-red-800"><i class="fas fa-exclamation-circle mr-2"></i><?= htmlspecialchars($error) ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Verification -->
                <div class="mb-8 p-6 rounded-lg bg-blue-50 border border-blue-200">
                    <h2 class="font-bold text-blue-900 mb-4">
                        <i class="fas fa-check-circle mr-2"></i>Verification
                    </h2>
                    <div class="space-y-2">
                        <div class="flex justify-between">
                            <span>image column:</span>
                            <span class="<?= $hasImage ? 'text-green-600 font-bold' : 'text-red-600 font-bold' ?>">
                                <?= $hasImage ? '✓ Exists' : '✗ Missing' ?>
                            </span>
                        </div>
                        <div class="flex justify-between">
                            <span>image_prompt column:</span>
                            <span class="<?= $hasPrompt ? 'text-green-600 font-bold' : 'text-red-600 font-bold' ?>">
                                <?= $hasPrompt ? '✓ Exists' : '✗ Missing' ?>
                            </span>
                        </div>
                        <div class="flex justify-between">
                            <span>image_generated_at column:</span>
                            <span class="<?= $hasTimestamp ? 'text-green-600 font-bold' : 'text-red-600 font-bold' ?>">
                                <?= $hasTimestamp ? '✓ Exists' : '✗ Missing' ?>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Status -->
                <?php if ($hasImage && $hasPrompt && $hasTimestamp): ?>
                    <div class="bg-green-50 border-2 border-green-200 rounded-lg p-8 text-center mb-8">
                        <div class="text-6xl text-green-600 mb-4">✓</div>
                        <h3 class="text-2xl font-bold text-green-900 mb-2">Migration Complete!</h3>
                        <p class="text-green-800 mb-6">All database columns are ready.</p>
                        <div class="space-y-2">
                            <a href="<?= ADMIN_URL ?>services.php" class="inline-block bg-green-600 text-white px-6 py-3 rounded-lg hover:bg-green-700 transition font-bold">
                                <i class="fas fa-arrow-right mr-2"></i>Go to Services Manager
                            </a>
                            <br>
                            <a href="<?= BASE_URL ?>test_gemini_setup.php" class="inline-block bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition font-bold">
                                <i class="fas fa-check mr-2"></i>Run Setup Test
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="bg-red-50 border-2 border-red-200 rounded-lg p-8 text-center mb-8">
                        <div class="text-6xl text-red-600 mb-4">✗</div>
                        <h3 class="text-2xl font-bold text-red-900 mb-2">Migration Failed</h3>
                        <p class="text-red-800 mb-6">Some columns are still missing.</p>
                        <button onclick="location.reload()" class="inline-block bg-red-600 text-white px-6 py-3 rounded-lg hover:bg-red-700 transition font-bold">
                            <i class="fas fa-sync mr-2"></i>Try Again
                        </button>
                    </div>
                <?php endif; ?>

                <!-- Manual SQL -->
                <div class="bg-gray-50 border border-gray-200 rounded-lg p-6">
                    <h2 class="font-bold text-gray-900 mb-4">
                        <i class="fas fa-code mr-2"></i>Manual SQL (If Needed)
                    </h2>
                    <p class="text-gray-700 mb-3">If the above didn't work, run this SQL manually:</p>
                    <div class="bg-white p-4 rounded border border-gray-300 overflow-x-auto">
                        <code class="text-sm text-gray-800">
ALTER TABLE services ADD COLUMN image VARCHAR(255) AFTER icon;<br>
ALTER TABLE services ADD COLUMN image_prompt TEXT AFTER image;<br>
ALTER TABLE services ADD COLUMN image_generated_at DATETIME AFTER image_prompt;<br>
CREATE INDEX idx_image ON services(image);
                        </code>
                    </div>
                    <p class="text-sm text-gray-600 mt-3">Run this in phpMyAdmin or MySQL command line</p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
