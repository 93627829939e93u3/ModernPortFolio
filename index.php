<?php
require_once __DIR__ . '/config/config.php';

$database = new Database();
$db = $database->getConnection();

// Get about info
$stmt = $db->query("SELECT * FROM about LIMIT 1");
$about = $stmt->fetch();

// Get featured projects
$stmt = $db->query("SELECT * FROM projects WHERE is_featured = 1 ORDER BY display_order LIMIT 6");
$featured_projects = $stmt->fetchAll();

// Get skills count
$stmt = $db->query("SELECT COUNT(*) as count FROM skills");
$skills_count = $stmt->fetch()['count'];

// Track visit
$stmt = $db->prepare("INSERT INTO visits_analytics (page_url, page_type, ip_address, user_agent, visit_date, visit_time) VALUES (?, ?, ?, ?, CURDATE(), CURTIME())");
$stmt->execute([$_SERVER['REQUEST_URI'], 'homepage', $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT']]);
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= html_entity_decode($about['name'] ?? 'Portfolio') ?> - <?= html_entity_decode($about['tagline'] ?? 'Developer') ?></title>
    <meta name="description" content="<?= html_entity_decode(substr($about['summary'] ?? '', 0, 160)) ?>">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-lg fixed w-full top-0 z-50" x-data="{ open: false }">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <a href="<?= BASE_URL ?>" class="text-2xl font-bold text-blue-600">
                        <?= html_entity_decode($about['name'] ?? 'Portfolio') ?>
                    </a>
                </div>
                
                <!-- Desktop Menu -->
                <div class="hidden md:flex items-center space-x-8">
                    <a href="<?= BASE_URL ?>" class="text-gray-700 hover:text-blue-600 transition">Home</a>
                    <a href="<?= BASE_URL ?>about.php" class="text-gray-700 hover:text-blue-600 transition">About</a>
                    <a href="<?= BASE_URL ?>skills.php" class="text-gray-700 hover:text-blue-600 transition">Skills</a>
                    <a href="<?= BASE_URL ?>services.php" class="text-gray-700 hover:text-blue-600 transition">Services</a>
                    <a href="<?= BASE_URL ?>projects.php" class="text-gray-700 hover:text-blue-600 transition">Projects</a>
                    <a href="<?= BASE_URL ?>certificates.php" class="text-gray-700 hover:text-blue-600 transition">Certificates</a>
                    <a href="<?= BASE_URL ?>contact.php" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 transition">Contact</a>
                </div>
                
                <!-- Mobile Menu Button -->
                <div class="md:hidden flex items-center">
                    <button @click="open = !open" class="text-gray-700">
                        <i class="fas fa-bars text-2xl"></i>
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Mobile Menu -->
        <div x-show="open" @click.away="open = false" class="md:hidden">
            <div class="px-2 pt-2 pb-3 space-y-1 sm:px-3 bg-white border-t">
                <a href="<?= BASE_URL ?>" class="block px-3 py-2 text-gray-700 hover:bg-gray-100">Home</a>
                <a href="<?= BASE_URL ?>about.php" class="block px-3 py-2 text-gray-700 hover:bg-gray-100">About</a>
                <a href="<?= BASE_URL ?>skills.php" class="block px-3 py-2 text-gray-700 hover:bg-gray-100">Skills</a>
                <a href="<?= BASE_URL ?>services.php" class="block px-3 py-2 text-gray-700 hover:bg-gray-100">Services</a>
                <a href="<?= BASE_URL ?>projects.php" class="block px-3 py-2 text-gray-700 hover:bg-gray-100">Projects</a>
                <a href="<?= BASE_URL ?>certificates.php" class="block px-3 py-2 text-gray-700 hover:bg-gray-100">Certificates</a>
                <a href="<?= BASE_URL ?>contact.php" class="block px-3 py-2 text-gray-700 hover:bg-gray-100">Contact</a>
            </div>
        </div>
    </nav>
    
    <!-- Hero Section -->
    <section class="pt-32 pb-20 px-4">
        <div class="max-w-7xl mx-auto">
            <div class="flex flex-col md:flex-row items-center justify-between">
                <div class="md:w-1/2 mb-10 md:mb-0">
                    <h1 class="text-5xl md:text-6xl font-bold text-gray-900 mb-4">
                        Hi, I'm <span class="text-blue-600"><?= htmlspecialchars($about['name'] ?? 'Developer', ENT_QUOTES, 'UTF-8') ?>
</span>
                    </h1>
                    <p class="text-2xl text-gray-600 mb-6">
                        <?= html_entity_decode($about['tagline'] ?? 'Full Stack Developer') ?>
                    </p>
                    <p class="text-lg text-gray-700 mb-8">
                        <?= html_entity_decode(substr($about['summary'] ?? '', 0, 200)) ?>...
                    </p>
                    <div class="flex space-x-4">
                        <a href="<?= BASE_URL ?>contact.php" class="bg-blue-600 text-white px-6 py-3 rounded-md hover:bg-blue-700 transition">
                            <i class="fas fa-envelope"></i> Get In Touch
                        </a>
                        <a href="<?= BASE_URL ?>projects.php" class="bg-gray-200 text-gray-800 px-6 py-3 rounded-md hover:bg-gray-300 transition">
                            <i class="fas fa-folder"></i> View Projects
                        </a>
                    </div>
                    
                    <!-- Social Links -->
                    <div class="mt-8 flex space-x-4">
                        <?php if ($about['github_url']): ?>
                            <a href="<?= html_entity_decode($about['github_url']) ?>" target="_blank" class="text-gray-600 hover:text-blue-600 text-2xl">
                                <i class="fab fa-github"></i>
                            </a>
                        <?php endif; ?>
                        <?php if ($about['linkedin_url']): ?>
                            <a href="<?= html_entity_decode($about['linkedin_url']) ?>" target="_blank" class="text-gray-600 hover:text-blue-600 text-2xl">
                                <i class="fab fa-linkedin"></i>
                            </a>
                        <?php endif; ?>
                        <?php if ($about['twitter_url']): ?>
                            <a href="<?= html_entity_decode($about['twitter_url']) ?>" target="_blank" class="text-gray-600 hover:text-blue-600 text-2xl">
                                <i class="fab fa-twitter"></i>
                            </a>
                        <?php endif; ?>
                        <?php if ($about['instagram_url']): ?>
                            <a href="<?= html_entity_decode($about['instagram_url']) ?>" target="_blank" class="text-gray-600 hover:text-blue-600 text-2xl">
                                <i class="fab fa-instagram"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="md:w-1/2 flex justify-center">
                    <?php if ($about && $about['profile_photo']): ?>
                        <img src="<?= BASE_URL ?>uploads/profile/<?= html_entity_decode($about['profile_photo']) ?>" 
                             alt="<?= html_entity_decode($about['name']) ?>" 
                             class="w-80 h-80 rounded-full object-cover shadow-2xl border-8 border-white">
                    <?php else: ?>
                        <div class="w-80 h-80 rounded-full bg-gradient-to-br from-blue-400 to-blue-600 flex items-center justify-center shadow-2xl">
                            <i class="fas fa-user text-white text-9xl"></i>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Stats Section -->
    <section class="py-16 bg-white">
        <div class="max-w-7xl mx-auto px-4">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-8">
                <div class="text-center">
                    <div class="text-4xl font-bold text-blue-600 mb-2"><?= count($featured_projects) ?>+</div>
                    <div class="text-gray-600">Projects</div>
                </div>
                <div class="text-center">
                    <div class="text-4xl font-bold text-blue-600 mb-2"><?= $skills_count ?>+</div>
                    <div class="text-gray-600">Skills</div>
                </div>
                <div class="text-center">
                    <div class="text-4xl font-bold text-blue-600 mb-2">5+</div>
                    <div class="text-gray-600">Years Experience</div>
                </div>
                <div class="text-center">
                    <div class="text-4xl font-bold text-blue-600 mb-2">100+</div>
                    <div class="text-gray-600">Happy Clients</div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Featured Projects -->
    <section class="py-20 px-4">
        <div class="max-w-7xl mx-auto">
            <h2 class="text-4xl font-bold text-center text-gray-900 mb-12">Featured Projects</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php foreach ($featured_projects as $project): ?>
                    <div class="bg-white rounded-lg shadow-lg overflow-hidden hover:shadow-xl transition">
                        <?php if ($project['thumbnail']): ?>
                            <img src="<?= BASE_URL . html_entity_decode($project['thumbnail']) ?>" 
                                 alt="<?= html_entity_decode($project['name']) ?>" 
                                 class="w-full h-48 object-cover">
                        <?php else: ?>
                            <div class="w-full h-48 bg-gradient-to-br from-blue-400 to-blue-600 flex items-center justify-center">
                                <i class="fas fa-folder text-white text-6xl"></i>
                            </div>
                        <?php endif; ?>
                        <div class="p-6">
                            <h3 class="text-xl font-bold text-gray-900 mb-2"><?= html_entity_decode($project['name']) ?></h3>
                            <p class="text-gray-600 mb-4"><?= html_entity_decode(substr($project['summary'] ?? '', 0, 100)) ?>...</p>
                            <div class="flex justify-between items-center">
                                <a href="<?= BASE_URL ?>project-detail.php?slug=<?= html_entity_decode($project['slug']) ?>" 
                                   class="text-blue-600 hover:text-blue-700">
                                    View Details <i class="fas fa-arrow-right"></i>
                                </a>
                                <?php if ($project['live_url']): ?>
                                    <a href="<?= html_entity_decode($project['live_url']) ?>" target="_blank" 
                                       class="text-gray-600 hover:text-gray-700">
                                        <i class="fas fa-external-link-alt"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="text-center mt-12">
                <a href="<?= BASE_URL ?>projects.php" class="bg-blue-600 text-white px-8 py-3 rounded-md hover:bg-blue-700 transition">
                    View All Projects <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>
    </section>
    
    <!-- CTA Section -->
    <section class="py-20 bg-blue-600 text-white">
        <div class="max-w-4xl mx-auto text-center px-4">
            <h2 class="text-4xl font-bold mb-6">Let's Work Together</h2>
            <p class="text-xl mb-8">Have a project in mind? Let's discuss how I can help you achieve your goals.</p>
            <a href="<?= BASE_URL ?>contact.php" class="bg-white text-blue-600 px-8 py-3 rounded-md hover:bg-gray-100 transition inline-block">
                <i class="fas fa-envelope"></i> Contact Me
            </a>
        </div>
    </section>
    
    <!-- Footer -->
    <footer class="bg-gray-900 text-white py-12">
        <div class="max-w-7xl mx-auto px-4">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div>
                    <h3 class="text-2xl font-bold mb-4"><?= html_entity_decode($about['name'] ?? 'Portfolio') ?></h3>
                    <p class="text-gray-400"><?= html_entity_decode($about['tagline'] ?? '') ?></p>
                </div>
                <div>
                    <h4 class="text-lg font-semibold mb-4">Quick Links</h4>
                    <ul class="space-y-2">
                        <li><a href="<?= BASE_URL ?>about.php" class="text-gray-400 hover:text-white">About</a></li>
                        <li><a href="<?= BASE_URL ?>projects.php" class="text-gray-400 hover:text-white">Projects</a></li>
                        <li><a href="<?= BASE_URL ?>services.php" class="text-gray-400 hover:text-white">Services</a></li>
                        <li><a href="<?= BASE_URL ?>contact.php" class="text-gray-400 hover:text-white">Contact</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="text-lg font-semibold mb-4">Contact</h4>
                    <ul class="space-y-2 text-gray-400">
                        <?php if ($about['email']): ?>
                            <li><i class="fas fa-envelope"></i> <?= html_entity_decode($about['email']) ?></li>
                        <?php endif; ?>
                        <?php if ($about['phone']): ?>
                            <li><i class="fas fa-phone"></i> <?= html_entity_decode($about['phone']) ?></li>
                        <?php endif; ?>
                        <?php if ($about['location']): ?>
                            <li><i class="fas fa-map-marker-alt"></i> <?= html_entity_decode($about['location']) ?></li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
            <div class="border-t border-gray-800 mt-8 pt-8 text-center text-gray-400">
                <p>&copy; <?= date('Y') ?> <?= html_entity_decode($about['name'] ?? 'Portfolio') ?>. All rights reserved.</p>
            </div>
        </div>
    </footer>
    
    <!-- Include Chatbot Widget -->
    <?php require_once __DIR__ . '/includes/chatbot_widget.php'; ?>
</body>
</html>
