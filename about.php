<?php
require_once __DIR__ . '/config/config.php';

$database = new Database();
$db = $database->getConnection();

// Get about info
$stmt = $db->query("SELECT * FROM about LIMIT 1");
$about = $stmt->fetch();

// Get skills count
$stmt = $db->query("SELECT COUNT(*) as count FROM skills");
$skillsCount = $stmt->fetch()['count'];

// Get projects count
$stmt = $db->query("SELECT COUNT(*) as count FROM projects");
$projectsCount = $stmt->fetch()['count'];

// Get certificates count
$stmt = $db->query("SELECT COUNT(*) as count FROM certificates");
$certificatesCount = $stmt->fetch()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About - <?= $about['name'] ?? 'Portfolio' ?></title>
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
                        <?= $about['name'] ?? 'Portfolio' ?>
                    </a>
                </div>
                <div class="hidden md:flex items-center space-x-8">
                    <a href="<?= BASE_URL ?>" class="text-gray-700 hover:text-blue-600">Home</a>
                    <a href="<?= BASE_URL ?>about.php" class="text-blue-600 font-medium">About</a>
                    <a href="<?= BASE_URL ?>skills.php" class="text-gray-700 hover:text-blue-600">Skills</a>
                    <a href="<?= BASE_URL ?>services.php" class="text-gray-700 hover:text-blue-600">Services</a>
                    <a href="<?= BASE_URL ?>projects.php" class="text-gray-700 hover:text-blue-600">Projects</a>
                    <a href="<?= BASE_URL ?>certificates.php" class="text-gray-700 hover:text-blue-600">Certificates</a>
                    <a href="<?= BASE_URL ?>contact.php" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700">Contact</a>
                </div>
            </div>
        </div>
    </nav>
    
    <!-- About Section -->
    <section class="pt-32 pb-20 px-4">
        <div class="max-w-7xl mx-auto">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center mb-20">
                <!-- Profile Image -->
                <div class="flex justify-center">
                    <?php if ($about['profile_photo']): ?>
                        <img src="<?= BASE_URL ?>uploads/profile/<?= html_entity_decode($about['profile_photo']) ?>" 
                             alt="<?= html_entity_decode($about['name']) ?>" 
                             class="w-80 h-80 rounded-full object-cover shadow-2xl border-8 border-white">
                    <?php else: ?>
                        <div class="w-80 h-80 rounded-full bg-gradient-to-br from-blue-500 to-purple-600 flex items-center justify-center shadow-2xl">
                            <i class="fas fa-user text-9xl text-white opacity-50"></i>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- About Content -->
                <div>
                    <h1 class="text-4xl md:text-5xl font-bold text-gray-900 mb-4">
                        About Me
                    </h1>
                    <h2 class="text-2xl text-blue-600 font-semibold mb-6">
                        <?= $about['tagline'] ?? '' ?>
                    </h2>
                    <p class="text-lg text-gray-700 leading-relaxed mb-6">
                        <?= nl2br($about['summary'] ?? '') ?>
                    </p>
                    
                    <!-- Contact Info -->
                    <div class="space-y-3 mb-6">
                        <?php if ($about['email']): ?>
                            <p class="flex items-center text-gray-700">
                                <i class="fas fa-envelope text-blue-600 mr-3 w-6"></i>
                                <a href="mailto:<?= $about['email'] ?>" class="hover:text-blue-600">
                                    <?= $about['email'] ?>
                                </a>
                            </p>
                        <?php endif; ?>
                        
                        <?php if ($about['phone']): ?>
                            <p class="flex items-center text-gray-700">
                                <i class="fas fa-phone text-blue-600 mr-3 w-6"></i>
                                <a href="tel:<?= $about['phone'] ?>" class="hover:text-blue-600">
                                    <?= $about['phone'] ?>
                                </a>
                            </p>
                        <?php endif; ?>
                        
                        <?php if ($about['location']): ?>
                            <p class="flex items-center text-gray-700">
                                <i class="fas fa-map-marker-alt text-blue-600 mr-3 w-6"></i>
                                <?= $about['location'] ?>
                            </p>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Social Links -->
                    <div class="flex space-x-4 mb-6">
                        <?php if ($about['github_url']): ?>
                            <a href="<?= $about['github_url'] ?>" target="_blank" 
                               class="w-12 h-12 bg-gray-900 text-white rounded-full flex items-center justify-center hover:bg-gray-700 transition">
                                <i class="fab fa-github text-xl"></i>
                            </a>
                        <?php endif; ?>
                        <?php if ($about['linkedin_url']): ?>
                            <a href="<?= $about['linkedin_url'] ?>" target="_blank" 
                               class="w-12 h-12 bg-blue-600 text-white rounded-full flex items-center justify-center hover:bg-blue-700 transition">
                                <i class="fab fa-linkedin text-xl"></i>
                            </a>
                        <?php endif; ?>
                        <?php if ($about['twitter_url']): ?>
                            <a href="<?= $about['twitter_url'] ?>" target="_blank" 
                               class="w-12 h-12 bg-blue-400 text-white rounded-full flex items-center justify-center hover:bg-blue-500 transition">
                                <i class="fab fa-twitter text-xl"></i>
                            </a>
                        <?php endif; ?>
                        <?php if ($about['instagram_url']): ?>
                            <a href="<?= $about['instagram_url'] ?>" target="_blank" 
                               class="w-12 h-12 bg-pink-600 text-white rounded-full flex items-center justify-center hover:bg-pink-700 transition">
                                <i class="fab fa-instagram text-xl"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Download Resume -->
                    <?php if ($about['resume_file']): ?>
                        <a href="<?= BASE_URL . $about['resume_file'] ?>" download 
                           class="inline-block bg-blue-600 text-white px-8 py-3 rounded-md hover:bg-blue-700 transition font-medium">
                            <i class="fas fa-download mr-2"></i>Download Resume
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Stats -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-20">
                <div class="bg-white rounded-lg shadow-lg p-8 text-center transform hover:scale-105 transition">
                    <div class="text-5xl font-bold text-blue-600 mb-2"><?= $projectsCount ?>+</div>
                    <div class="text-gray-600 font-medium">Projects Completed</div>
                </div>
                <div class="bg-white rounded-lg shadow-lg p-8 text-center transform hover:scale-105 transition">
                    <div class="text-5xl font-bold text-green-600 mb-2"><?= $skillsCount ?>+</div>
                    <div class="text-gray-600 font-medium">Skills Mastered</div>
                </div>
                <div class="bg-white rounded-lg shadow-lg p-8 text-center transform hover:scale-105 transition">
                    <div class="text-5xl font-bold text-purple-600 mb-2"><?= $certificatesCount ?>+</div>
                    <div class="text-gray-600 font-medium">Certifications</div>
                </div>
                <div class="bg-white rounded-lg shadow-lg p-8 text-center transform hover:scale-105 transition">
                    <div class="text-5xl font-bold text-orange-600 mb-2">100%</div>
                    <div class="text-gray-600 font-medium">Client Satisfaction</div>
                </div>
            </div>
            
            <!-- CTA Section -->
            <div class="bg-gradient-to-r from-blue-600 to-purple-600 rounded-lg shadow-xl p-12 text-white text-center">
                <h2 class="text-3xl font-bold mb-4">Let's Work Together</h2>
                <p class="text-xl mb-8">Have a project in mind? Let's create something amazing together!</p>
                <div class="flex justify-center space-x-4">
                    <a href="<?= BASE_URL ?>contact.php" 
                       class="bg-white text-blue-600 px-8 py-3 rounded-md font-bold hover:bg-gray-100 transition">
                        <i class="fas fa-envelope mr-2"></i>Get In Touch
                    </a>
                    <a href="<?= BASE_URL ?>projects.php" 
                       class="bg-transparent border-2 border-white text-white px-8 py-3 rounded-md font-bold hover:bg-white hover:text-blue-600 transition">
                        <i class="fas fa-folder mr-2"></i>View My Work
                    </a>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Footer -->
    <footer class="bg-gray-900 text-white py-12">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <p>&copy; <?= date('Y') ?> <?= $about['name'] ?? 'Portfolio' ?>. All rights reserved.</p>
        </div>
    </footer>
    
    <!-- Include Chatbot Widget -->
    <?php require_once __DIR__ . '/includes/chatbot_widget.php'; ?>
</body>
</html>
