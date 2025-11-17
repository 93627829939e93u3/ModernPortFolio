<?php
require_once __DIR__ . '/config/config.php';

$database = new Database();
$db = $database->getConnection();

$success = false;
$message = '';
$token = sanitize($_GET['token'] ?? '');

if ($token) {
    // Find subscriber by token
    $stmt = $db->prepare("SELECT id, email, name FROM subscribers WHERE verification_token = ? AND verified_at IS NULL");
    $stmt->execute([$token]);
    
    if ($stmt->rowCount() > 0) {
        $subscriber = $stmt->fetch();
        
        // Mark as verified
        $stmt = $db->prepare("UPDATE subscribers SET verified_at = NOW(), is_active = 1 WHERE id = ?");
        $stmt->execute([$subscriber['id']]);
        
        $success = true;
        $message = "Thank you! Your subscription has been confirmed. You will now receive notifications about new projects, certificates, and services.";
    } else {
        $message = "Invalid verification token or already verified.";
    }
} else {
    $message = "No verification token provided.";
}

// Get about info for navigation
$stmt = $db->query("SELECT * FROM about LIMIT 1");
$about = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $success ? 'Subscription Confirmed' : 'Subscription Error' ?> - <?= htmlspecialchars($about['name'] ?? 'Portfolio') ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-lg fixed w-full top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <a href="<?= BASE_URL ?>" class="text-2xl font-bold text-blue-600">
                        <?= htmlspecialchars($about['name'] ?? 'Portfolio') ?>
                    </a>
                </div>
                <div class="hidden md:flex items-center space-x-8">
                    <a href="<?= BASE_URL ?>" class="text-gray-700 hover:text-blue-600">Home</a>
                    <a href="<?= BASE_URL ?>about.php" class="text-gray-700 hover:text-blue-600">About</a>
                    <a href="<?= BASE_URL ?>contact.php" class="bg-blue-600 text-white px-4 py-2 rounded-md">Contact</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Verification Result -->
    <section class="pt-32 pb-20 px-4 min-h-screen flex items-center">
        <div class="max-w-2xl mx-auto w-full">
            <div class="bg-white rounded-lg shadow-lg p-8 text-center">
                <?php if ($success): ?>
                    <div class="mb-6">
                        <i class="fas fa-check-circle text-6xl text-green-500"></i>
                    </div>
                    <h1 class="text-3xl font-bold text-gray-900 mb-4">Subscription Confirmed!</h1>
                    <p class="text-lg text-gray-600 mb-8"><?= htmlspecialchars($message) ?></p>
                    <div class="flex justify-center space-x-4">
                        <a href="<?= BASE_URL ?>" class="bg-blue-600 text-white px-6 py-3 rounded-md hover:bg-blue-700 transition font-medium">
                            <i class="fas fa-home mr-2"></i> Back to Home
                        </a>
                        <a href="<?= BASE_URL ?>contact.php" class="bg-gray-600 text-white px-6 py-3 rounded-md hover:bg-gray-700 transition font-medium">
                            <i class="fas fa-envelope mr-2"></i> Contact Us
                        </a>
                    </div>
                <?php else: ?>
                    <div class="mb-6">
                        <i class="fas fa-exclamation-circle text-6xl text-red-500"></i>
                    </div>
                    <h1 class="text-3xl font-bold text-gray-900 mb-4">Verification Error</h1>
                    <p class="text-lg text-gray-600 mb-8"><?= htmlspecialchars($message) ?></p>
                    <div class="flex justify-center space-x-4">
                        <a href="<?= BASE_URL ?>contact.php" class="bg-blue-600 text-white px-6 py-3 rounded-md hover:bg-blue-700 transition font-medium">
                            <i class="fas fa-envelope mr-2"></i> Try Subscribing Again
                        </a>
                        <a href="<?= BASE_URL ?>" class="bg-gray-600 text-white px-6 py-3 rounded-md hover:bg-gray-700 transition font-medium">
                            <i class="fas fa-home mr-2"></i> Back to Home
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-gray-900 text-white py-12">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <p>&copy; <?= date('Y') ?> <?= htmlspecialchars($about['name'] ?? 'Portfolio') ?>. All rights reserved.</p>
        </div>
    </footer>

    <!-- Include Chatbot Widget -->
    <?php require_once __DIR__ . '/includes/chatbot_widget.php'; ?>
</body>
</html>
