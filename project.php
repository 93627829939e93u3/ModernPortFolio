<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/MarkdownFormatter.php';

$database = new Database();
$db = $database->getConnection();

$project = null;
if (isset($_GET['slug'])) {
    $slug = sanitize($_GET['slug']);
    $stmt = $db->prepare("SELECT * FROM projects WHERE slug = ?");
    $stmt->execute([$slug]);
    $project = $stmt->fetch();
}

if (!$project) {
    // Redirect to 404 or projects page
    header('Location: ' . BASE_URL . 'projects.php');
    exit;
}

// Track visit
$stmt = $db->prepare("INSERT INTO visits_analytics (page_url, page_type, ip_address, user_agent, visit_date, visit_time) VALUES (?, ?, ?, ?, CURDATE(), CURTIME())");
$stmt->execute([$_SERVER['REQUEST_URI'], 'project_detail', $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT']]);

$pageTitle = htmlspecialchars($project['name']) . ' - Project Details';
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?></title>
    <meta name="description" content="<?= htmlspecialchars(substr($project['description'] ?? '', 0, 160)) ?>">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        .markdown-body {
            padding: 0;
            font-size: 15px;
            line-height: 1.6;
        }
        
        /* Code blocks */
        .markdown-body pre {
            background-color: #1f2937;
            border-radius: 6px;
            padding: 12px;
            overflow-x: auto;
            margin: 12px 0 !important;
            border: 1px solid #374151;
            margin-left: 0 !important;
            margin-right: 0 !important;
            padding-left: 12px !important;
        }
        
        .markdown-body code {
            font-family: 'Courier New', Courier, monospace;
            font-size: 13px;
            line-height: 1.5;
            color: #e5e7eb;
            padding: 0 !important;
            margin: 0 !important;
            white-space: pre;
            display: block;
            letter-spacing: 0.3px;
        }
        
        /* Headings */
        .markdown-body h1 {
            font-size: 28px;
            font-weight: 700;
            margin-top: 16px !important;
            margin-bottom: 10px !important;
            padding-bottom: 8px;
            border-bottom: 2px solid #3b82f6;
            color: #ffffff;
        }
        
        .markdown-body h2 {
            font-size: 22px;
            font-weight: 700;
            margin-top: 14px !important;
            margin-bottom: 8px !important;
            padding-bottom: 6px;
            border-bottom: 2px solid #3b82f6;
            color: #ffffff;
        }
        
        .markdown-body h3 {
            font-size: 18px;
            font-weight: 600;
            margin-top: 10px !important;
            margin-bottom: 6px !important;
            color: #e5e7eb;
        }
        
        /* Lists */
        .markdown-body ul, .markdown-body ol {
            margin-left: 24px !important;
            margin-bottom: 8px !important;
            margin-top: 6px !important;
        }
        
        .markdown-body li {
            margin-bottom: 6px !important;
            padding-left: 4px;
            color: #d1d5db;
        }
        
        .markdown-body li strong {
            color: #ffffff;
        }
        
        /* Paragraphs */
        .markdown-body p {
            margin: 0 0 8px 0 !important;
            padding: 0 !important;
            color: #d1d5db;
            line-height: 1.6;
        }
        
        .markdown-body p:last-child {
            margin-bottom: 0 !important;
        }
        
        /* Links */
        .markdown-body a {
            color: #60a5fa;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.2s ease;
        }
        
        .markdown-body a:hover {
            color: #93c5fd;
            text-decoration: underline;
        }
        
        /* Inline code */
        .markdown-body code:not(pre code) {
            background-color: #374151 !important;
            color: #86efac !important;
            padding: 2px 6px !important;
            border-radius: 3px;
            font-size: 12px;
            margin: 0 2px !important;
            border: 1px solid #4b5563;
        }
        
        /* Blockquotes */
        .markdown-body blockquote {
            border-left: 4px solid #3b82f6;
            margin: 8px 0 !important;
            padding: 8px 12px !important;
            background-color: rgba(59, 130, 246, 0.1);
            color: #d1d5db;
        }
        
        /* Horizontal rule */
        .markdown-body hr {
            background-color: #374151;
            border: none;
            height: 1px;
            margin: 12px 0 !important;
        }
        
        /* Tables */
        .markdown-body table {
            border-collapse: collapse;
            width: 100%;
            margin: 8px 0 !important;
            font-size: 14px;
        }
        
        .markdown-body th {
            background-color: #374151;
            color: #ffffff;
            padding: 8px;
            text-align: left;
            border: 1px solid #4b5563;
            font-weight: 600;
        }
        
        .markdown-body td {
            padding: 8px;
            border: 1px solid #4b5563;
            color: #d1d5db;
        }
        
        .markdown-body tr:nth-child(even) {
            background-color: rgba(31, 41, 55, 0.5);
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-lg fixed w-full top-0 z-50" x-data="{ open: false }">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <a href="<?= BASE_URL ?>" class="text-2xl font-bold text-blue-600">
                        <?= htmlspecialchars($about['name'] ?? 'Portfolio') ?>
                    </a>
                </div>
                
                <!-- Desktop Menu -->
                <div class="hidden md:flex items-center space-x-8">
                    <a href="<?= BASE_URL ?>" class="text-gray-700 hover:text-blue-600 transition">Home</a>
                    <a href="<?= BASE_URL ?>about.php" class="text-gray-700 hover:text-blue-600 transition">About</a>
                    <a href="<?= BASE_URL ?>skills.php" class="text-gray-700 hover:text-blue-600 transition">Skills</a>
                    <a href="<?= BASE_URL ?>services.php" class="text-gray-700 hover:text-blue-600 transition">Services</a>
                    <a href="<?= BASE_URL ?>projects.php" class="text-blue-600 hover:text-blue-600 transition font-medium">Projects</a>
                    <a href="<?= BASE_URL ?>certificates.php" class="text-gray-700 hover:text-blue-600 transition">Certificates</a>
                    <a href="<?= BASE_URL ?>contact.php" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 transition">Contact</a>
                </div>
            </div>
        </div>
    </nav>

<div class="container mx-auto px-4 py-8 mt-16">
    <nav class="text-sm breadcrumbs mb-4">
        <ul>
            <li><a href="<?= BASE_URL ?>">Home</a></li> 
            <li><a href="<?= BASE_URL ?>projects.php">Projects</a></li>
            <li><?= htmlspecialchars($project['name']) ?></li>
        </ul>
    </nav>

    <h1 class="text-4xl font-extrabold text-gray-900 mb-6"><?= htmlspecialchars($project['name']) ?></h1>
    <p class="text-xl text-gray-700 mb-8"><?= htmlspecialchars($project['description']) ?></p>

    <?php if ($project['thumbnail']): ?>
        <img src="<?= BASE_URL . htmlspecialchars($project['thumbnail']) ?>" alt="<?= htmlspecialchars($project['name']) ?> Thumbnail" class="rounded-lg shadow-lg mb-8 w-full h-96 object-cover">
    <?php endif; ?>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mb-8">
        <div class="md:col-span-2">
            <h2 class="text-2xl font-bold text-gray-800 mb-4">Summary</h2>
            <p class="text-gray-600 leading-relaxed mb-6"><?= htmlspecialchars($project['summary']) ?></p>

            <h2 class="text-2xl font-bold text-gray-800 mb-4">Technology Stack</h2>
            <p class="text-gray-600 leading-relaxed mb-6"><?= htmlspecialchars($project['tech_stack']) ?></p>

            <div class="flex space-x-4 mb-8">
                <?php if ($project['live_url']): ?>
                    <a href="<?= htmlspecialchars($project['live_url']) ?>" target="_blank" class="px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition flex items-center">
                        <i class="fas fa-external-link-alt mr-2"></i> Live Demo
                    </a>
                <?php endif; ?>
            </div>

            <?php if ($project['readme_file']): ?>
                <h2 class="text-2xl font-bold text-gray-800 mb-4">Project README</h2>
                <div class="bg-gray-900 p-8 rounded-lg shadow-2xl markdown-body border-l-4 border-blue-500">
                    <?php
                    $readmePath = __DIR__ . '/' . $project['readme_file'];
                    if (file_exists($readmePath)) {
                        $readmeContent = file_get_contents($readmePath);
                        echo formatMarkdown($readmeContent);
                    } else {
                        echo '<p class="text-red-400">README file not found.</p>';
                    }
                    ?>
                </div>
            <?php else: ?>
                <?php if ($project['github_url']): ?>
                    <h2 class="text-2xl font-bold text-gray-800 mb-4">View on GitHub</h2>
                    <div class="bg-blue-50 border border-blue-200 rounded-md p-4 mb-4 flex items-center justify-between">
                        <p class="text-sm text-gray-700">
                            <i class="fas fa-info-circle text-blue-600 mr-2"></i>
                            This project does not have a README file uploaded yet. You can view the code on GitHub.
                        </p>
                        <a href="<?= htmlspecialchars($project['github_url']) ?>" target="_blank" class="px-6 py-3 bg-gray-800 text-white rounded-lg hover:bg-gray-900 transition flex items-center">
                            <i class="fab fa-github mr-2"></i> View on GitHub
                        </a>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

        </div>
        
        <div class="md:col-span-1">
            <div class="bg-white p-6 rounded-lg shadow-md mb-6">
                <h3 class="text-xl font-bold text-gray-800 mb-4">Project Details</h3>
                <p class="text-gray-700 mb-2"><strong class="font-semibold">Category:</strong> <?= htmlspecialchars($project['category']) ?></p>
                <p class="text-gray-700 mb-2"><strong class="font-semibold">Created:</strong> <?= date('F j, Y', strtotime($project['created_at'])) ?></p>
                <!-- Add more details here if needed -->
            </div>

            <!-- More related projects or ads could go here -->
        </div>
    </div>
</div>

    <!-- Footer -->
    <footer class="bg-gray-900 text-white py-12">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <p>&copy; <?= date('Y') ?> <?= htmlspecialchars($about['name'] ?? 'Portfolio') ?>. All rights reserved.</p>
        </div>
    </footer>
    
    <!-- Include Chatbot Widget -->
    <?php require_once __DIR__ . '/includes/chatbot_widget.php'; ?>
    
    <script>
    function copyCode(button, encodedCode) {
        const decodedCode = atob(encodedCode);
        
        navigator.clipboard.writeText(decodedCode).then(() => {
            const originalHTML = button.innerHTML;
            button.innerHTML = '<i class="fas fa-check"></i> Copied!';
            button.classList.add('bg-green-600');
            button.classList.remove('bg-blue-600', 'hover:bg-blue-700');
            
            setTimeout(() => {
                button.innerHTML = originalHTML;
                button.classList.remove('bg-green-600');
                button.classList.add('bg-blue-600', 'hover:bg-blue-700');
            }, 2000);
        }).catch(err => {
            alert('Failed to copy code');
        });
    }
    </script>
</body>
</html>
