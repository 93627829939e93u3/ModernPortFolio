<?php
require_once __DIR__ . '/../config/config.php';
requireLogin();

$database = new Database();
$db = $database->getConnection();

$success = '';
$error = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'send_notification') {
        $type = sanitize($_POST['notification_type']);
        $title = sanitize($_POST['title']);
        $message = sanitize($_POST['message']);
        
        // Get all active subscribers
        $stmt = $db->prepare("SELECT email, name FROM subscribers WHERE is_active = 1 AND verified_at IS NOT NULL");
        $stmt->execute();
        $subscribers = $stmt->fetchAll();
        
        if (empty($subscribers)) {
            $error = 'No active subscribers to notify';
        } else {
            require_once __DIR__ . '/../includes/Email.php';
            $emailService = new Email();
            
            $sent = 0;
            foreach ($subscribers as $subscriber) {
                $body = "
                    <h2>{$title}</h2>
                    <p>Hi " . htmlspecialchars($subscriber['name'] ?: 'there') . ",</p>
                    <p>" . nl2br(htmlspecialchars($message)) . "</p>
                    <p><a href='" . BASE_URL . "'>Visit Portfolio</a></p>
                ";
                
                if ($emailService->send($subscriber['email'], $title, $body)) {
                    $sent++;
                }
            }
            
            // Log the notification
            $stmt = $db->prepare("INSERT INTO notifications_log (type, title, message, recipients_count, sent_at) VALUES (?, ?, ?, ?, NOW())");
            $stmt->execute([$type, $title, $message, $sent]);
            
            $success = "Notification sent to {$sent} subscribers";
        }
    }
    
    if ($action === 'delete_subscriber') {
        $id = (int)$_POST['subscriber_id'];
        $stmt = $db->prepare("UPDATE subscribers SET is_active = 0, unsubscribed_at = NOW() WHERE id = ?");
        $stmt->execute([$id]);
        $success = 'Subscriber removed';
    }
}

// Get subscribers
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$stmt = $db->prepare("SELECT COUNT(*) as total FROM subscribers WHERE is_active = 1");
$stmt->execute();
$total = $stmt->fetch()['total'];
$pages = ceil($total / $limit);

$stmt = $db->prepare("SELECT * FROM subscribers WHERE is_active = 1 ORDER BY subscribed_at DESC LIMIT ? OFFSET ?");
$stmt->execute([$limit, $offset]);
$subscribers = $stmt->fetchAll();

// Get notification statistics
$stmt = $db->query("SELECT 
    COUNT(*) as total_subs,
    SUM(CASE WHEN verified_at IS NOT NULL THEN 1 ELSE 0 END) as verified_subs
FROM subscribers WHERE is_active = 1");
$stats = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Newsletter Subscribers - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-lg fixed w-full top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <a href="index.php" class="text-2xl font-bold text-blue-600">Admin Panel</a>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="logout.php" class="text-gray-700 hover:text-blue-600">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="flex pt-20">
        <!-- Sidebar -->
        <div class="w-64 bg-gray-900 text-white min-h-screen p-6">
            <div class="space-y-4">
                <a href="index.php" class="block px-4 py-2 rounded hover:bg-gray-800">Dashboard</a>
                <a href="about.php" class="block px-4 py-2 rounded hover:bg-gray-800">About</a>
                <a href="skills.php" class="block px-4 py-2 rounded hover:bg-gray-800">Skills</a>
                <a href="services.php" class="block px-4 py-2 rounded hover:bg-gray-800">Services</a>
                <a href="projects.php" class="block px-4 py-2 rounded hover:bg-gray-800">Projects</a>
                <a href="certificates.php" class="block px-4 py-2 rounded hover:bg-gray-800">Certificates</a>
                <a href="messages.php" class="block px-4 py-2 rounded hover:bg-gray-800">Messages</a>
                <a href="subscribers.php" class="block px-4 py-2 rounded bg-gray-800">Subscribers</a>
                <a href="settings.php" class="block px-4 py-2 rounded hover:bg-gray-800">Settings</a>
            </div>
        </div>

        <!-- Main Content -->
        <div class="flex-1 p-8">
            <h1 class="text-3xl font-bold text-gray-900 mb-8">
                <i class="fas fa-envelope mr-2"></i> Newsletter Subscribers
            </h1>

            <!-- Statistics -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="text-4xl font-bold text-blue-600"><?= $stats['total_subs'] ?></div>
                    <div class="text-gray-600 mt-2">Total Subscribers</div>
                </div>
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="text-4xl font-bold text-green-600"><?= $stats['verified_subs'] ?></div>
                    <div class="text-gray-600 mt-2">Verified Subscribers</div>
                </div>
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="text-4xl font-bold text-yellow-600"><?= $total - $stats['verified_subs'] ?></div>
                    <div class="text-gray-600 mt-2">Pending Verification</div>
                </div>
            </div>

            <!-- Success/Error Messages -->
            <?php if ($success): ?>
                <div class="mb-6 rounded-md bg-green-50 p-4">
                    <p class="text-sm text-green-800"><i class="fas fa-check mr-2"></i><?= htmlspecialchars($success) ?></p>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="mb-6 rounded-md bg-red-50 p-4">
                    <p class="text-sm text-red-800"><i class="fas fa-exclamation mr-2"></i><?= htmlspecialchars($error) ?></p>
                </div>
            <?php endif; ?>

            <!-- Send Notification Section -->
            <div class="bg-white rounded-lg shadow-lg p-8 mb-8">
                <h2 class="text-2xl font-bold text-gray-900 mb-6">
                    <i class="fas fa-paper-plane mr-2"></i> Send Newsletter Notification
                </h2>
                
                <form method="POST" class="space-y-6">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    <input type="hidden" name="action" value="send_notification">
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Notification Type</label>
                        <select name="notification_type" required class="w-full border border-gray-300 rounded-md px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="general">General Announcement</option>
                            <option value="new_project">New Project</option>
                            <option value="new_certificate">New Certificate</option>
                            <option value="new_service">New Service</option>
                            <option value="update">Portfolio Update</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Subject Line</label>
                        <input type="text" name="title" required placeholder="Email subject" 
                               class="w-full border border-gray-300 rounded-md px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Message</label>
                        <textarea name="message" rows="8" required placeholder="Write your message here..."
                                  class="w-full border border-gray-300 rounded-md px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                        <p class="text-sm text-gray-500 mt-1">Message will be sent to all verified subscribers</p>
                    </div>
                    
                    <div class="flex justify-end">
                        <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-md hover:bg-blue-700 transition font-medium">
                            <i class="fas fa-send mr-2"></i> Send to All Subscribers
                        </button>
                    </div>
                </form>
            </div>

            <!-- Subscribers List -->
            <div class="bg-white rounded-lg shadow-lg overflow-hidden">
                <div class="p-6 border-b border-gray-200">
                    <h2 class="text-2xl font-bold text-gray-900">
                        <i class="fas fa-users mr-2"></i> Subscribers List
                    </h2>
                </div>
                
                <?php if (empty($subscribers)): ?>
                    <div class="p-8 text-center text-gray-500">
                        <i class="fas fa-inbox text-4xl mb-4"></i>
                        <p>No subscribers yet</p>
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-100 border-b border-gray-200">
                                <tr>
                                    <th class="px-6 py-3 text-left text-sm font-medium text-gray-900">Email</th>
                                    <th class="px-6 py-3 text-left text-sm font-medium text-gray-900">Name</th>
                                    <th class="px-6 py-3 text-left text-sm font-medium text-gray-900">Status</th>
                                    <th class="px-6 py-3 text-left text-sm font-medium text-gray-900">Subscribed</th>
                                    <th class="px-6 py-3 text-left text-sm font-medium text-gray-900">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($subscribers as $sub): ?>
                                    <tr class="border-b border-gray-200 hover:bg-gray-50">
                                        <td class="px-6 py-3 text-sm text-gray-900"><?= htmlspecialchars($sub['email']) ?></td>
                                        <td class="px-6 py-3 text-sm text-gray-600"><?= htmlspecialchars($sub['name'] ?? '-') ?></td>
                                        <td class="px-6 py-3 text-sm">
                                            <?php if ($sub['verified_at']): ?>
                                                <span class="px-3 py-1 rounded-full bg-green-100 text-green-800 text-xs font-medium">
                                                    <i class="fas fa-check-circle mr-1"></i> Verified
                                                </span>
                                            <?php else: ?>
                                                <span class="px-3 py-1 rounded-full bg-yellow-100 text-yellow-800 text-xs font-medium">
                                                    <i class="fas fa-clock mr-1"></i> Pending
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-3 text-sm text-gray-600">
                                            <?= date('M d, Y', strtotime($sub['subscribed_at'])) ?>
                                        </td>
                                        <td class="px-6 py-3 text-sm">
                                            <form method="POST" class="inline-block" onsubmit="return confirm('Unsubscribe this user?');">
                                                <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                                                <input type="hidden" name="action" value="delete_subscriber">
                                                <input type="hidden" name="subscriber_id" value="<?= $sub['id'] ?>">
                                                <button type="submit" class="text-red-600 hover:text-red-900 text-sm font-medium">
                                                    <i class="fas fa-trash mr-1"></i> Remove
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <?php if ($pages > 1): ?>
                        <div class="px-6 py-4 border-t border-gray-200 flex justify-center space-x-2">
                            <?php if ($page > 1): ?>
                                <a href="?page=<?= $page - 1 ?>" class="px-3 py-1 rounded border border-gray-300 hover:bg-gray-100">Previous</a>
                            <?php endif; ?>
                            
                            <?php for ($i = 1; $i <= $pages; $i++): ?>
                                <a href="?page=<?= $i ?>" class="px-3 py-1 rounded border <?= $i === $page ? 'bg-blue-600 text-white' : 'border-gray-300 hover:bg-gray-100' ?>">
                                    <?= $i ?>
                                </a>
                            <?php endfor; ?>
                            
                            <?php if ($page < $pages): ?>
                                <a href="?page=<?= $page + 1 ?>" class="px-3 py-1 rounded border border-gray-300 hover:bg-gray-100">Next</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Include Chatbot Widget -->
    <?php require_once __DIR__ . '/../includes/chatbot_widget.php'; ?>
</body>
</html>
