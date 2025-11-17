<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/MarkdownFormatter.php';

$database = new Database();
$db = $database->getConnection();

// Get about info
$stmt = $db->query("SELECT * FROM about LIMIT 1");
$about = $stmt->fetch();

// Get active services
$stmt = $db->query("SELECT * FROM services WHERE is_active = 1 ORDER BY display_order");
$services = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Services - <?= htmlspecialchars($about['name'] ?? 'Portfolio') ?></title>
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
                    <a href="<?= BASE_URL ?>skills.php" class="text-gray-700 hover:text-blue-600">Skills</a>
                    <a href="<?= BASE_URL ?>services.php" class="text-blue-600 font-medium">Services</a>
                    <a href="<?= BASE_URL ?>projects.php" class="text-gray-700 hover:text-blue-600">Projects</a>
                    <a href="<?= BASE_URL ?>certificates.php" class="text-gray-700 hover:text-blue-600">Certificates</a>
                    <a href="<?= BASE_URL ?>contact.php" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700">Contact</a>
                </div>
            </div>
        </div>
    </nav>
    
    <!-- Services Section -->
    <section class="pt-32 pb-20 px-4">
        <div class="max-w-7xl mx-auto">
            <div class="text-center mb-16">
                <h1 class="text-4xl md:text-5xl font-bold text-gray-900 mb-4">My Services</h1>
                <p class="text-xl text-gray-600">What I can do for you</p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php foreach ($services as $service): ?>
                    <div class="bg-white rounded-lg shadow-lg overflow-hidden hover:shadow-xl transition transform hover:-translate-y-2">
                        <?php if (!empty($service['image'])): ?>
                            <div class="relative bg-gray-200 overflow-hidden" style="aspect-ratio: 2/1;">
                                <img src="<?= BASE_URL . htmlspecialchars($service['image']) ?>" alt="<?= htmlspecialchars($service['title']) ?>" class="w-full h-full object-cover">
                            </div>
                        <?php else: ?>
                            <div class="bg-gradient-to-br from-blue-400 to-blue-600 flex items-center justify-center" style="aspect-ratio: 2/1;">
                                <i class="<?= htmlspecialchars($service['icon']) ?> text-6xl text-white opacity-50"></i>
                            </div>
                        <?php endif; ?>
                        
                        <div class="p-8">
                            <div class="text-center mb-6">
                                <div class="inline-flex items-center justify-center w-20 h-20 bg-blue-100 rounded-full mb-4">
                                    <i class="<?= htmlspecialchars($service['icon']) ?> text-4xl text-blue-600"></i>
                                </div>
                                <h3 class="text-2xl font-bold text-gray-900"><?= htmlspecialchars($service['title']) ?></h3>
                            </div>
                        
                        <p class="text-gray-600 mb-6 text-center font-semibold leading-relaxed"><?= formatMarkdown($service['summary']) ?></p>
                        
                        <div class="border-t pt-6 space-y-3">
                            <?php if ($service['price']): ?>
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-600"><i class="fas fa-tag text-blue-600 mr-2"></i>Price:</span>
                                    <span class="font-bold text-gray-900"><?= htmlspecialchars($service['price']) ?></span>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($service['duration']): ?>
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-600"><i class="fas fa-clock text-blue-600 mr-2"></i>Duration:</span>
                                    <span class="font-bold text-gray-900"><?= htmlspecialchars($service['duration']) ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="mt-6 space-y-3">
                            <a href="<?= BASE_URL ?>appointments.php?service_id=<?= $service['id'] ?>" 
                               class="block w-full bg-blue-600 text-white text-center px-6 py-3 rounded-md hover:bg-blue-700 transition font-semibold">
                                <i class="fas fa-calendar-check mr-2"></i>Book Appointment
                            </a>
                            <a href="<?= BASE_URL ?>contact.php?service=<?= urlencode($service['title']) ?>" 
                               class="block w-full bg-gray-200 text-gray-800 text-center px-6 py-3 rounded-md hover:bg-gray-300 transition">
                                <i class="fas fa-envelope mr-2"></i>Send Message
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <div class="mt-16 text-center">
                <div class="bg-gradient-to-r from-blue-600 to-purple-600 rounded-lg shadow-xl p-12 text-white">
                    <h2 class="text-3xl font-bold mb-4">Ready to Start Your Project?</h2>
                    <p class="text-xl mb-8">Let's discuss how I can help bring your ideas to life</p>
                    <a href="<?= BASE_URL ?>contact.php" 
                       class="inline-block bg-white text-blue-600 px-8 py-3 rounded-md font-bold hover:bg-gray-100 transition">
                        <i class="fas fa-paper-plane mr-2"></i>Contact Me Now
                    </a>
                </div>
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
