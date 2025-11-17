<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/MarkdownFormatter.php';

$database = new Database();
$db = $database->getConnection();

// Get about info
$stmt = $db->query("SELECT * FROM about LIMIT 1");
$about = $stmt->fetch();

// Get search query
$searchQuery = sanitize($_GET['search'] ?? '');
$categoryFilter = sanitize($_GET['category'] ?? '');

// Build query
$query = "SELECT * FROM projects WHERE 1=1";
$params = [];

if ($searchQuery) {
    $query .= " AND (name LIKE ? OR description LIKE ? OR summary LIKE ?)";
    $searchTerm = '%' . $searchQuery . '%';
    $params = [$searchTerm, $searchTerm, $searchTerm];
}

if ($categoryFilter) {
    $query .= " AND category = ?";
    $params[] = $categoryFilter;
}

$query .= " ORDER BY is_featured DESC, created_at DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$projects = $stmt->fetchAll();

// Get all categories for filter
$stmt = $db->query("SELECT DISTINCT category FROM projects WHERE category IS NOT NULL AND category != '' ORDER BY category");
$categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Projects - <?= htmlspecialchars($about['name'] ?? 'Portfolio') ?></title>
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
                    <a href="<?= BASE_URL ?>projects.php" class="text-blue-600 font-medium">Projects</a>
                    <a href="<?= BASE_URL ?>certificates.php" class="text-gray-700 hover:text-blue-600">Certificates</a>
                    <a href="<?= BASE_URL ?>contact.php" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700">Contact</a>
                </div>
            </div>
        </div>
    </nav>
    
    <!-- Projects Section -->
    <section class="pt-32 pb-20 px-4">
        <div class="max-w-7xl mx-auto">
            <div class="text-center mb-16">
                <h1 class="text-4xl md:text-5xl font-bold text-gray-900 mb-4">My Projects</h1>
                <p class="text-xl text-gray-600">A showcase of my recent work</p>
            </div>
            
            <!-- Search and Filter Section -->
            <div class="bg-white rounded-lg shadow-md p-6 mb-8">
                <form method="GET" class="space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <!-- Search Input -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Search Projects</label>
                            <input type="text" name="search" placeholder="Search by name, description..." 
                                   value="<?= htmlspecialchars($searchQuery) ?>"
                                   class="w-full border border-gray-300 rounded-md px-4 py-2 focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        </div>
                        
                        <!-- Category Filter -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Filter by Category</label>
                            <select name="category" class="w-full border border-gray-300 rounded-md px-4 py-2 focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                <option value="">All Categories</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= htmlspecialchars($cat) ?>" <?= $categoryFilter === $cat ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cat) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <!-- Buttons -->
                        <div class="flex items-end gap-2">
                            <button type="submit" class="flex-1 bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 transition font-medium">
                                <i class="fas fa-search mr-2"></i>Search
                            </button>
                            <?php if ($searchQuery || $categoryFilter): ?>
                                <a href="<?= BASE_URL ?>projects.php" class="flex-1 bg-gray-400 text-white px-4 py-2 rounded-md hover:bg-gray-500 transition font-medium text-center">
                                    <i class="fas fa-times mr-2"></i>Clear
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </form>
                
                <!-- Results Info -->
                <?php if ($searchQuery || $categoryFilter): ?>
                    <div class="mt-4 p-3 bg-blue-50 border border-blue-200 rounded-md">
                        <p class="text-sm text-blue-800">
                            <i class="fas fa-info-circle mr-2"></i>
                            Found <strong><?= count($projects) ?></strong> project<?= count($projects) !== 1 ? 's' : '' ?>
                            <?php if ($searchQuery): ?>
                                matching "<strong><?= htmlspecialchars($searchQuery) ?></strong>"
                            <?php endif; ?>
                            <?php if ($categoryFilter): ?>
                                in category "<strong><?= htmlspecialchars($categoryFilter) ?></strong>"
                            <?php endif; ?>
                        </p>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Projects Grid -->
            <?php if (count($projects) > 0): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php foreach ($projects as $project): ?>
                    <div class="bg-white rounded-lg shadow-lg overflow-hidden hover:shadow-xl transition transform hover:-translate-y-2">
                        <?php if ($project['thumbnail']): ?>
                            <div class="relative">
                                <img src="<?= BASE_URL . htmlspecialchars($project['thumbnail']) ?>" 
                                     alt="<?= htmlspecialchars($project['name']) ?>" 
                                     class="w-full h-56 object-cover">
                                <?php if ($project['is_featured']): ?>
                                    <div class="absolute top-4 right-4 bg-yellow-500 text-white px-3 py-1 rounded-full text-sm font-bold">
                                        <i class="fas fa-star mr-1"></i>Featured
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="w-full h-56 bg-gradient-to-br from-blue-500 to-purple-600 flex items-center justify-center">
                                <i class="fas fa-project-diagram text-6xl text-white opacity-50"></i>
                            </div>
                        <?php endif; ?>
                        
                        <div class="p-6">
                            <h3 class="text-xl font-bold text-gray-900 mb-3"><?= htmlspecialchars($project['name']) ?></h3>
                            <p class="text-gray-600 mb-4 font-semibold leading-relaxed"><?= formatMarkdown($project['summary'] ?: substr($project['description'], 0, 120)) ?>...</p>
                            
                            <?php if ($project['tech_stack']): ?>
                                <div class="flex flex-wrap gap-2 mb-4">
                                    <?php foreach (array_slice(explode(',', $project['tech_stack']), 0, 4) as $tech): ?>
                                        <span class="px-3 py-1 bg-blue-100 text-blue-800 text-xs rounded-full font-medium">
                                            <?= htmlspecialchars(trim($tech)) ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="flex space-x-3 pt-4 border-t">
                                <a href="<?= BASE_URL ?>project.php?slug=<?= htmlspecialchars($project['slug']) ?>" 
                                   class="flex-1 bg-gray-700 text-white text-center px-4 py-2 rounded-md hover:bg-gray-800 transition">
                                    <i class="fas fa-info-circle mr-2"></i>Details
                                </a>
                                <?php if ($project['github_url']): ?>
                                    <a href="<?= htmlspecialchars($project['github_url']) ?>" target="_blank" 
                                       class="flex-1 bg-gray-900 text-white text-center px-4 py-2 rounded-md hover:bg-gray-800 transition">
                                        <i class="fab fa-github mr-2"></i>Code
                                    </a>
                                <?php endif; ?>
                                <?php if ($project['live_url']): ?>
                                    <a href="<?= htmlspecialchars($project['live_url']) ?>" target="_blank" 
                                       class="flex-1 bg-blue-600 text-white text-center px-4 py-2 rounded-md hover:bg-blue-700 transition">
                                        <i class="fas fa-external-link-alt mr-2"></i>Live Demo
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
                <div class="bg-white rounded-lg shadow-md p-12 text-center">
                    <i class="fas fa-search text-6xl text-gray-300 mb-4"></i>
                    <h3 class="text-2xl font-bold text-gray-900 mb-2">No Projects Found</h3>
                    <p class="text-gray-600 mb-6">
                        <?php if ($searchQuery || $categoryFilter): ?>
                            No projects match your search criteria. Try adjusting your filters or search terms.
                        <?php else: ?>
                            No projects available at the moment.
                        <?php endif; ?>
                    </p>
                    <?php if ($searchQuery || $categoryFilter): ?>
                        <a href="<?= BASE_URL ?>projects.php" class="inline-block bg-blue-600 text-white px-6 py-2 rounded-md hover:bg-blue-700 transition">
                            <i class="fas fa-redo mr-2"></i>View All Projects
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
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
