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
    
    if ($action === 'mark_read') {
        $id = (int)$_POST['id'];
        $stmt = $db->prepare("UPDATE messages SET status = 'read', read_at = NOW() WHERE id = ?");
        $stmt->execute([$id]);
        $success = 'Message marked as read';
    }
    
    if ($action === 'delete_message') {
        $id = (int)$_POST['id'];
        $stmt = $db->prepare("DELETE FROM messages WHERE id = ?");
        $stmt->execute([$id]);
        $success = 'Message deleted successfully';
    }
    
    if ($action === 'reply') {
        $id = (int)$_POST['id'];
        $reply = sanitize($_POST['reply']);
        
        // Get message details
        $stmt = $db->prepare("SELECT * FROM messages WHERE id = ?");
        $stmt->execute([$id]);
        $message = $stmt->fetch();
        
        if ($message) {
            // Save reply to database
            $stmt = $db->prepare("UPDATE messages SET status = 'replied', reply_message = ?, replied_at = NOW() WHERE id = ?");
            $stmt->execute([$reply, $id]);
            
            // Try to send email if PHPMailer is available
            if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
                require_once __DIR__ . '/../includes/Email.php';
                $emailService = new Email();
                
                $subject = "Re: " . $message['subject'];
                $body = "<p>Dear {$message['name']},</p><p>{$reply}</p><p>Best regards,<br>Portfolio Team</p>";
                
                $emailService->send($message['email'], $subject, $body);
            }
            
            $success = 'Reply saved successfully! (Email will be sent when Composer is installed)';
        }
    }
}

// Get filter
$filter = $_GET['filter'] ?? 'all';
$search = $_GET['search'] ?? '';

// Build query
$sql = "SELECT * FROM messages WHERE 1=1";
$params = [];

if ($filter === 'unread') {
    $sql .= " AND status = 'unread'";
} elseif ($filter === 'read') {
    $sql .= " AND status = 'read'";
} elseif ($filter === 'replied') {
    $sql .= " AND status = 'replied'";
} elseif ($filter === 'spam') {
    $sql .= " AND priority = 'spam'";
}

if ($search) {
    $sql .= " AND (name LIKE ? OR email LIKE ? OR subject LIKE ? OR message LIKE ?)";
    $searchTerm = "%{$search}%";
    $params = [$searchTerm, $searchTerm, $searchTerm, $searchTerm];
}

$sql .= " ORDER BY created_at DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$messages = $stmt->fetchAll();

// Get counts
$stmt = $db->query("SELECT COUNT(*) as count FROM messages WHERE status = 'unread'");
$unreadCount = $stmt->fetch()['count'];

$pageTitle = 'Messages Manager';
include 'includes/header.php';
?>

<div class="py-6">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 md:px-8">
        <div class="flex justify-between items-center">
            <h1 class="text-2xl font-semibold text-gray-900">
                Messages 
                <?php if ($unreadCount > 0): ?>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-red-100 text-red-800">
                        <?= $unreadCount ?> unread
                    </span>
                <?php endif; ?>
            </h1>
        </div>
    </div>
    
    <div class="max-w-7xl mx-auto px-4 sm:px-6 md:px-8 mt-6">
        <?php if ($success): ?>
            <div class="rounded-md bg-green-50 p-4 mb-4">
                <p class="text-sm text-green-800"><?= htmlspecialchars($success) ?></p>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="rounded-md bg-red-50 p-4 mb-4">
                <p class="text-sm text-red-800"><?= htmlspecialchars($error) ?></p>
            </div>
        <?php endif; ?>
        
        <!-- Filters -->
        <div class="bg-white shadow rounded-lg p-4 mb-6">
            <div class="flex flex-wrap gap-4 items-center">
                <div class="flex space-x-2">
                    <a href="?filter=all" class="px-4 py-2 rounded-md <?= $filter === 'all' ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700' ?>">
                        All
                    </a>
                    <a href="?filter=unread" class="px-4 py-2 rounded-md <?= $filter === 'unread' ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700' ?>">
                        Unread
                    </a>
                    <a href="?filter=read" class="px-4 py-2 rounded-md <?= $filter === 'read' ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700' ?>">
                        Read
                    </a>
                    <a href="?filter=replied" class="px-4 py-2 rounded-md <?= $filter === 'replied' ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700' ?>">
                        Replied
                    </a>
                    <a href="?filter=spam" class="px-4 py-2 rounded-md <?= $filter === 'spam' ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700' ?>">
                        Spam
                    </a>
                </div>
                
                <form method="GET" class="flex-1 max-w-md">
                    <input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>">
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" 
                           placeholder="Search messages..." 
                           class="w-full border border-gray-300 rounded-md px-4 py-2">
                </form>
            </div>
        </div>
        
        <!-- Messages List -->
        <div class="bg-white shadow rounded-lg overflow-hidden">
            <?php if (empty($messages)): ?>
                <div class="p-8 text-center text-gray-500">
                    <i class="fas fa-inbox text-4xl mb-4"></i>
                    <p>No messages found</p>
                </div>
            <?php else: ?>
                <div class="divide-y divide-gray-200">
                    <?php foreach ($messages as $msg): ?>
                        <div class="p-6 hover:bg-gray-50 <?= $msg['status'] === 'unread' ? 'bg-blue-50' : '' ?>">
                            <div class="flex items-start justify-between">
                                <div class="flex-1">
                                    <div class="flex items-center mb-2">
                                        <h3 class="text-lg font-medium text-gray-900 mr-3">
                                            <?= htmlspecialchars($msg['name']) ?>
                                        </h3>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium 
                                            <?php
                                            $statusColors = [
                                                'unread' => 'bg-yellow-100 text-yellow-800',
                                                'read' => 'bg-blue-100 text-blue-800',
                                                'replied' => 'bg-green-100 text-green-800'
                                            ];
                                            echo $statusColors[$msg['status']] ?? 'bg-gray-100 text-gray-800';
                                            ?>">
                                            <?= ucfirst($msg['status']) ?>
                                        </span>
                                        
                                        <?php if ($msg['priority'] === 'high'): ?>
                                            <span class="ml-2 inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                                <i class="fas fa-exclamation-circle mr-1"></i> High Priority
                                            </span>
                                        <?php elseif ($msg['priority'] === 'spam'): ?>
                                            <span class="ml-2 inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                                <i class="fas fa-ban mr-1"></i> Spam
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <p class="text-sm text-gray-600 mb-1">
                                        <i class="fas fa-envelope"></i> <?= htmlspecialchars($msg['email']) ?>
                                    </p>
                                    
                                    <p class="text-sm font-medium text-gray-900 mb-2">
                                        <strong>Subject:</strong> <?= htmlspecialchars($msg['subject']) ?>
                                    </p>
                                    
                                    <p class="text-sm text-gray-700 mb-3">
                                        <?= nl2br(htmlspecialchars($msg['message'])) ?>
                                    </p>
                                    
                                    <?php if (!empty($msg['reply_message'])): ?>
                                        <div class="mt-3 p-3 bg-green-50 border-l-4 border-green-500 rounded">
                                            <p class="text-xs font-semibold text-green-800 mb-1">
                                                <i class="fas fa-reply"></i> Your Reply:
                                            </p>
                                            <p class="text-sm text-gray-700">
                                                <?= nl2br(htmlspecialchars($msg['reply_message'])) ?>
                                            </p>
                                            <?php if ($msg['replied_at']): ?>
                                                <p class="text-xs text-gray-500 mt-1">
                                                    Replied on: <?= date('M d, Y H:i', strtotime($msg['replied_at'])) ?>
                                                </p>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <p class="text-xs text-gray-500 mt-2">
                                        <i class="fas fa-clock"></i> <?= date('M d, Y H:i', strtotime($msg['created_at'])) ?>
                                    </p>
                                </div>
                                
                                <div class="ml-4 flex flex-col space-y-2">
                                    <?php if ($msg['status'] === 'unread'): ?>
                                        <form method="POST">
                                            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                                            <input type="hidden" name="action" value="mark_read">
                                            <input type="hidden" name="id" value="<?= $msg['id'] ?>">
                                            <button type="submit" class="bg-blue-600 text-white px-3 py-1 rounded-md hover:bg-blue-700 text-sm">
                                                <i class="fas fa-check"></i> Mark Read
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    
                                    <button onclick="openReplyModal(<?= $msg['id'] ?>, '<?= htmlspecialchars($msg['name']) ?>', '<?= htmlspecialchars($msg['email']) ?>')" 
                                            class="bg-green-600 text-white px-3 py-1 rounded-md hover:bg-green-700 text-sm">
                                        <i class="fas fa-reply"></i> Reply
                                    </button>
                                    
                                    <form method="POST" onsubmit="return confirm('Delete this message?')">
                                        <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                                        <input type="hidden" name="action" value="delete_message">
                                        <input type="hidden" name="id" value="<?= $msg['id'] ?>">
                                        <button type="submit" class="bg-red-600 text-white px-3 py-1 rounded-md hover:bg-red-700 text-sm w-full">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Reply Modal -->
<div id="replyModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-full max-w-2xl shadow-lg rounded-md bg-white">
        <h3 class="text-lg font-medium mb-4">Reply to <span id="replyName"></span></h3>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
            <input type="hidden" name="action" value="reply">
            <input type="hidden" name="id" id="replyId">
            
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">To: <span id="replyEmail"></span></label>
            </div>
            
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Your Reply *</label>
                <textarea name="reply" rows="6" required 
                          class="w-full border border-gray-300 rounded-md px-3 py-2"></textarea>
            </div>
            
            <div class="flex justify-end space-x-2">
                <button type="button" onclick="document.getElementById('replyModal').classList.add('hidden')" 
                        class="bg-gray-300 text-gray-700 px-4 py-2 rounded-md">Cancel</button>
                <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded-md">
                    <i class="fas fa-paper-plane"></i> Send Reply
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openReplyModal(id, name, email) {
    document.getElementById('replyId').value = id;
    document.getElementById('replyName').textContent = name;
    document.getElementById('replyEmail').textContent = email;
    document.getElementById('replyModal').classList.remove('hidden');
}
</script>

<?php require_once __DIR__ . '/../includes/chatbot_widget.php'; ?>

<?php include 'includes/footer.php'; ?>
