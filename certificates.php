<?php
require_once __DIR__ . '/config/config.php';

$database = new Database();
$db = $database->getConnection();

// Get about info
$stmt = $db->query("SELECT * FROM about LIMIT 1");
$about = $stmt->fetch();

// Get all certificates
$stmt = $db->query("SELECT * FROM certificates ORDER BY issue_date DESC");
$certificates = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificates - <?= htmlspecialchars($about['name'] ?? 'Portfolio') ?></title>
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
                    <a href="<?= BASE_URL ?>services.php" class="text-gray-700 hover:text-blue-600">Services</a>
                    <a href="<?= BASE_URL ?>projects.php" class="text-gray-700 hover:text-blue-600">Projects</a>
                    <a href="<?= BASE_URL ?>certificates.php" class="text-blue-600 font-medium">Certificates</a>
                    <a href="<?= BASE_URL ?>contact.php" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700">Contact</a>
                </div>
            </div>
        </div>
    </nav>
    
    <!-- Certificates Section -->
    <section class="pt-32 pb-20 px-4">
        <div class="max-w-7xl mx-auto">
            <div class="text-center mb-16">
                <h1 class="text-4xl md:text-5xl font-bold text-gray-900 mb-4">My Certificates</h1>
                <p class="text-xl text-gray-600">Professional certifications and achievements</p>
            </div>
            
            <?php if (empty($certificates)): ?>
                <div class="text-center py-16">
                    <i class="fas fa-certificate text-6xl text-gray-300 mb-4"></i>
                    <p class="text-xl text-gray-500">No certificates available yet</p>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                    <?php foreach ($certificates as $cert): ?>
                        <div class="bg-white rounded-lg shadow-lg overflow-hidden hover:shadow-xl transition transform hover:-translate-y-2">
                            <?php if ($cert['thumbnail']): ?>
                                <div class="relative group">
                                    <img src="<?= BASE_URL . htmlspecialchars($cert['thumbnail']) ?>" 
                                         alt="<?= htmlspecialchars($cert['title']) ?>" 
                                         class="w-full h-64 object-cover">
                                    <!-- Overlay on hover -->
                                    <div class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-50 transition-all duration-300 flex items-center justify-center">
                                        <button onclick="openModal('<?= BASE_URL . htmlspecialchars($cert['thumbnail']) ?>', '<?= htmlspecialchars($cert['title']) ?>')" 
                                                class="opacity-0 group-hover:opacity-100 bg-white text-blue-600 px-4 py-2 rounded-md font-medium transition-all">
                                            <i class="fas fa-search-plus mr-2"></i>View Full
                                        </button>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="w-full h-64 bg-gradient-to-br from-blue-500 to-purple-600 flex items-center justify-center">
                                    <i class="fas fa-certificate text-8xl text-white opacity-50"></i>
                                </div>
                            <?php endif; ?>
                            
                            <div class="p-6">
                                <h3 class="text-xl font-bold text-gray-900 mb-3"><?= htmlspecialchars($cert['title']) ?></h3>
                                
                                <div class="space-y-2 mb-4">
                                    <p class="text-sm text-gray-600 flex items-center">
                                        <i class="fas fa-building text-blue-600 mr-2 w-5"></i>
                                        <strong class="mr-2">Issuer:</strong> 
                                        <?= htmlspecialchars($cert['institute']) ?>
                                    </p>
                                    
                                    <p class="text-sm text-gray-600 flex items-center">
                                        <i class="fas fa-calendar text-blue-600 mr-2 w-5"></i>
                                        <strong class="mr-2">Issued:</strong> 
                                        <?= date('F Y', strtotime($cert['issue_date'])) ?>
                                    </p>
                                </div>
                                
                                <?php if ($cert['description']): ?>
                                    <p class="text-sm text-gray-600 mb-4 line-clamp-3">
                                        <?= htmlspecialchars($cert['description']) ?>
                                    </p>
                                <?php endif; ?>
                                
                                <div class="pt-4 border-t">
                                    <div class="flex items-center justify-between text-xs text-gray-500">
                                        <span><i class="fas fa-check-circle text-green-600 mr-1"></i>Verified</span>
                                        <span><?= date('Y', strtotime($cert['issue_date'])) ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <!-- Stats Section -->
            <?php if (!empty($certificates)): ?>
                <div class="mt-16 bg-gradient-to-r from-blue-600 to-purple-600 rounded-lg shadow-xl p-12 text-white text-center">
                    <h2 class="text-3xl font-bold mb-4">Continuous Learning</h2>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mt-8">
                        <div>
                            <div class="text-5xl font-bold mb-2"><?= count($certificates) ?></div>
                            <div class="text-xl">Total Certificates</div>
                        </div>
                        <div>
                            <div class="text-5xl font-bold mb-2">
                                <?= count(array_unique(array_column($certificates, 'institute'))) ?>
                            </div>
                            <div class="text-xl">Institutions</div>
                        </div>
                        <div>
                            <div class="text-5xl font-bold mb-2">
                                <?= date('Y') - min(array_map(fn($c) => date('Y', strtotime($c['issue_date'])), $certificates)) + 1 ?>+
                            </div>
                            <div class="text-xl">Years Learning</div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>
    
    <!-- Image Modal -->
    <div id="imageModal" class="hidden fixed inset-0 bg-black bg-opacity-75 z-50 flex items-center justify-center p-4" onclick="closeModal()">
        <div class="relative max-w-5xl w-full" onclick="event.stopPropagation()">
            <button onclick="closeModal()" class="absolute -top-10 right-0 text-white text-3xl hover:text-gray-300">
                <i class="fas fa-times"></i>
            </button>
            <img id="modalImage" src="" alt="" class="w-full h-auto rounded-lg shadow-2xl">
            <p id="modalTitle" class="text-white text-center mt-4 text-xl font-medium"></p>
        </div>
    </div>
    
    <!-- Footer -->
    <footer class="bg-gray-900 text-white py-12">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <p>&copy; <?= date('Y') ?> <?= htmlspecialchars($about['name'] ?? 'Portfolio') ?>. All rights reserved.</p>
        </div>
    </footer>
    
    <script>
        function openModal(imageSrc, title) {
            document.getElementById('modalImage').src = imageSrc;
            document.getElementById('modalTitle').textContent = title;
            document.getElementById('imageModal').classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }
        
        function closeModal() {
            document.getElementById('imageModal').classList.add('hidden');
            document.body.style.overflow = 'auto';
        }
        
        // Close modal on Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeModal();
            }
        });
    </script>
</body>
</html>
