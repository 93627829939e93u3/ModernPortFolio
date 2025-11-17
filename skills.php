<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/MarkdownFormatter.php';

$database = new Database();
$db = $database->getConnection();

// Get about info
$stmt = $db->query("SELECT * FROM about LIMIT 1");
$about = $stmt->fetch();

// Get skill categories and skills
$stmt = $db->query("SELECT * FROM skill_categories ORDER BY display_order");
$categories = $stmt->fetchAll();

$stmt = $db->query("SELECT s.*, sc.name as category_name FROM skills s LEFT JOIN skill_categories sc ON s.category_id = sc.id ORDER BY s.category_id, s.display_order");
$skills = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Skills - <?= htmlspecialchars($about['name'] ?? 'Portfolio') ?></title>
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
                    <a href="<?= BASE_URL ?>skills.php" class="text-blue-600 font-medium">Skills</a>
                    <a href="<?= BASE_URL ?>services.php" class="text-gray-700 hover:text-blue-600">Services</a>
                    <a href="<?= BASE_URL ?>projects.php" class="text-gray-700 hover:text-blue-600">Projects</a>
                    <a href="<?= BASE_URL ?>certificates.php" class="text-gray-700 hover:text-blue-600">Certificates</a>
                    <a href="<?= BASE_URL ?>contact.php" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700">Contact</a>
                </div>
            </div>
        </div>
    </nav>
    
    <!-- Skills Section -->
    <section class="pt-32 pb-20 px-4">
        <div class="max-w-7xl mx-auto">
            <div class="text-center mb-16">
                <h1 class="text-4xl md:text-5xl font-bold text-gray-900 mb-4">My Skills</h1>
                <p class="text-xl text-gray-600">Technologies and tools I work with</p>
            </div>
            
            <?php foreach ($categories as $category): ?>
                <div class="mb-12">
                    <h2 class="text-2xl font-bold text-gray-900 mb-6 flex items-center">
                        
                        <?php if (!empty($category['icon'])): ?>
                            <?php if (strpos($category['icon'], 'uploads/') === 0): ?>
                                <img src="<?= BASE_URL . $category['icon'] ?>" alt="<?= $category['name'] ?>" class="w-8 h-8 mr-3 object-cover" onerror="this.style.display='none'">
                            <?php else: ?>
                                <i class="<?= $category['icon'] ?> text-2xl mr-3"></i>
                            <?php endif; ?>
                        <?php endif; ?>
                        <?= $category['name'] ?>
                    </h2>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <?php 
                        $categorySkills = array_filter($skills, fn($s) => $s['category_id'] == $category['id']);
                        foreach ($categorySkills as $skill): 
                        ?>
                            <div class="bg-white rounded-lg shadow-lg p-6 hover:shadow-xl transition">
                                <div class="flex items-center mb-4">
                                    <i class="<?= $skill['icon'] ?> text-3xl text-blue-600 mr-4"></i>
                                    <h3 class="text-lg font-bold text-gray-900"><?= $skill['name'] ?></h3>
                                </div>
                                
                                <div class="mb-2">
                                    <div class="flex justify-between text-sm text-gray-600 mb-1">
                                        <span>Proficiency</span>
                                        <span><?= $skill['proficiency'] ?>%</span>
                                    </div>
                                    <div class="w-full bg-gray-200 rounded-full h-3">
                                        <div class="bg-gradient-to-r from-blue-500 to-purple-600 h-3 rounded-full transition-all duration-1000" 
                                             style="width: <?= $skill['proficiency'] ?>%"></div>
                                    </div>
                                </div>
                                
                                <?php if ($skill['summary']): ?>
                                    <p class="text-sm text-gray-600 mt-3 leading-relaxed"><?= formatMarkdown($skill['summary']) ?></p>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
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
