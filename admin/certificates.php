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
    
    if ($action === 'add_certificate') {
        $title = sanitize($_POST['title']);
        $institute = sanitize($_POST['issuer']);
        $issue_date = sanitize($_POST['issue_date']);
        $description = sanitize($_POST['description'] ?? '');
        
        // Handle image upload
        $thumbnail = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
            $uploadDir = __DIR__ . '/../uploads/certificates/';
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $filename = uniqid('cert_') . '.' . $ext;
            $thumbnail = 'uploads/certificates/' . $filename;
            
            move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $filename);
        }
        
        $stmt = $db->prepare("INSERT INTO certificates (title, institute, issue_date, description, thumbnail) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$title, $institute, $issue_date, $description, $thumbnail]);
        
        // Get the newly inserted certificate
        $certId = $db->lastInsertId();
        $stmt = $db->prepare("SELECT * FROM certificates WHERE id = ?");
        $stmt->execute([$certId]);
        $newCert = $stmt->fetch();
        
        // Notify subscribers about new certificate
        require_once __DIR__ . '/../includes/Email.php';
        $emailService = new Email();
        $emailService->notifySubscribersNewCertificate($newCert);
        
        $success = 'Certificate added successfully';
        
        // Redirect to refresh the page
        header('Location: ' . $_SERVER['REQUEST_URI']);
        exit;
    }
    
    if ($action === 'edit_certificate') {
        $id = (int)$_POST['id'];
        $title = sanitize($_POST['title']);
        $institute = sanitize($_POST['issuer']);
        $issue_date = sanitize($_POST['issue_date']);
        $description = sanitize($_POST['description'] ?? '');
        
        // Get current certificate
        $stmt = $db->prepare("SELECT * FROM certificates WHERE id = ?");
        $stmt->execute([$id]);
        $cert = $stmt->fetch();
        
        // Handle image upload
        $thumbnail = $cert['thumbnail'];
        if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
            // Delete old image if exists
            if ($cert['thumbnail'] && file_exists(__DIR__ . '/../' . $cert['thumbnail'])) {
                unlink(__DIR__ . '/../' . $cert['thumbnail']);
            }
            
            $uploadDir = __DIR__ . '/../uploads/certificates/';
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $filename = uniqid('cert_') . '.' . $ext;
            $thumbnail = 'uploads/certificates/' . $filename;
            
            move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $filename);
        }
        
        $stmt = $db->prepare("UPDATE certificates SET title = ?, institute = ?, issue_date = ?, description = ?, thumbnail = ? WHERE id = ?");
        $stmt->execute([$title, $institute, $issue_date, $description, $thumbnail, $id]);
        $success = 'Certificate updated successfully';
        
        // Redirect to refresh the page
        header('Location: ' . $_SERVER['REQUEST_URI']);
        exit;
    }
    
    if ($action === 'delete_certificate') {
        $id = (int)$_POST['id'];
        
        // Get image path and delete file
        $stmt = $db->prepare("SELECT thumbnail FROM certificates WHERE id = ?");
        $stmt->execute([$id]);
        $cert = $stmt->fetch();
        
        if ($cert && $cert['thumbnail'] && file_exists(__DIR__ . '/../' . $cert['thumbnail'])) {
            unlink(__DIR__ . '/../' . $cert['thumbnail']);
        }
        
        $stmt = $db->prepare("DELETE FROM certificates WHERE id = ?");
        $stmt->execute([$id]);
        $success = 'Certificate deleted successfully';
        
        // Redirect to refresh the page
        header('Location: ' . $_SERVER['REQUEST_URI']);
        exit;
    }
}

// Get all certificates
$stmt = $db->query("SELECT * FROM certificates ORDER BY issue_date DESC");
$certificates = $stmt->fetchAll();

$pageTitle = 'Certificates Manager';
include 'includes/header.php';
?>

<div class="py-6">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 md:px-8">
        <div class="flex justify-between items-center">
            <h1 class="text-2xl font-semibold text-gray-900">Certificates Manager</h1>
            <button onclick="document.getElementById('addCertModal').classList.remove('hidden')" 
                    class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700">
                <i class="fas fa-plus"></i> Add Certificate
            </button>
        </div>
    </div>
    
    <div class="max-w-7xl mx-auto px-4 sm:px-6 md:px-8 mt-6">
        <?php if ($success): ?>
            <div class="rounded-md bg-green-50 p-4 mb-4">
                <p class="text-sm text-green-800"><?= htmlspecialchars($success) ?></p>
            </div>
        <?php endif; ?>
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($certificates as $cert): ?>
                <div class="bg-white rounded-lg shadow-lg overflow-hidden">
                    <?php if ($cert['thumbnail']): ?>
                        <img src="<?= BASE_URL . htmlspecialchars($cert['thumbnail']) ?>" 
                             alt="<?= htmlspecialchars($cert['title']) ?>" 
                             class="w-full h-48 object-cover">
                    <?php else: ?>
                        <div class="w-full h-48 bg-gradient-to-br from-blue-500 to-purple-600 flex items-center justify-center">
                            <i class="fas fa-certificate text-6xl text-white opacity-50"></i>
                        </div>
                    <?php endif; ?>
                    
                    <div class="p-6">
                        <h3 class="text-lg font-bold text-gray-900 mb-2"><?= htmlspecialchars($cert['title']) ?></h3>
                        <p class="text-sm text-gray-600 mb-2">
                            <i class="fas fa-building text-blue-600"></i> 
                            <strong>Issuer:</strong> <?= htmlspecialchars($cert['institute']) ?></p>
                        </p>
                        <p class="text-sm text-gray-600 mb-2">
                            <i class="fas fa-calendar text-blue-600"></i> 
                            <strong>Issued:</strong> <?= date('M Y', strtotime($cert['issue_date'])) ?>
                        </p>
                        
                        <?php if ($cert['description']): ?>
                            <p class="text-xs text-gray-600 mb-2">
                                <?= htmlspecialchars($cert['description']) ?>
                            </p>
                        <?php endif; ?>
                        
                        <div class="flex space-x-2 pt-4 border-t">
                            <button onclick="openEditCertificateModal(<?= $cert['id'] ?>, '<?= addslashes(htmlspecialchars($cert['title'])) ?>', '<?= addslashes(htmlspecialchars($cert['institute'])) ?>', '<?= $cert['issue_date'] ?>', '<?= addslashes(htmlspecialchars($cert['description'])) ?>')" 
                                    class="bg-yellow-500 text-white px-3 py-2 rounded-md hover:bg-yellow-600 text-sm">
                                    <i class="fas fa-edit"></i> Edit
                            </button>
                            <form method="POST" onsubmit="return confirm('Delete this certificate?')">
                                <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                                <input type="hidden" name="action" value="delete_certificate">
                                <input type="hidden" name="id" value="<?= $cert['id'] ?>">
                                <button type="submit" class="bg-red-600 text-white px-3 py-2 rounded-md hover:bg-red-700 text-sm">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Edit Certificate Modal -->
<div id="editCertModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-full max-w-2xl shadow-lg rounded-md bg-white">
        <h3 class="text-lg font-medium mb-4">Edit Certificate</h3>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
            <input type="hidden" name="action" value="edit_certificate">
            <input type="hidden" name="id" id="editCertId">
            
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Certificate Title *</label>
                    <input type="text" name="title" id="editCertTitle" required 
                           placeholder="e.g., AWS Certified Solutions Architect" 
                           class="w-full border border-gray-300 rounded-md px-3 py-2">
                </div>
                
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Issuing Organization *</label>
                        <input type="text" name="issuer" id="editCertIssuer" required 
                               placeholder="e.g., Amazon Web Services" 
                               class="w-full border border-gray-300 rounded-md px-3 py-2">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Issue Date *</label>
                        <input type="date" name="issue_date" id="editCertDate" required 
                               class="w-full border border-gray-300 rounded-md px-3 py-2">
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Description (Optional)</label>
                    <textarea name="description" id="editCertDescription" rows="3" 
                              placeholder="Add any additional details about this certificate" 
                              class="w-full border border-gray-300 rounded-md px-3 py-2"></textarea>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Certificate Image (optional - leave blank to keep current)</label>
                    <input type="file" name="image" class="w-full border border-gray-300 rounded-md px-3 py-2" accept="image/*">
                </div>
            </div>
            
            <div class="flex justify-end space-x-2 mt-6">
                <button type="button" onclick="document.getElementById('editCertModal').classList.add('hidden')" 
                        class="bg-gray-300 text-gray-700 px-4 py-2 rounded-md">Cancel</button>
                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-md">
                    <i class="fas fa-save"></i> Save Changes
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Add Certificate Modal -->
<div id="addCertModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-full max-w-2xl shadow-lg rounded-md bg-white">
        <h3 class="text-lg font-medium mb-4">Add New Certificate</h3>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
            <input type="hidden" name="action" value="add_certificate">
            
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Certificate Title *</label>
                    <input type="text" name="title" required 
                           placeholder="e.g., AWS Certified Solutions Architect" 
                           class="w-full border border-gray-300 rounded-md px-3 py-2">
                </div>
                
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Issuing Organization *</label>
                        <input type="text" name="issuer" required 
                               placeholder="e.g., Amazon Web Services" 
                               class="w-full border border-gray-300 rounded-md px-3 py-2">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Issue Date *</label>
                        <input type="date" name="issue_date" required 
                               class="w-full border border-gray-300 rounded-md px-3 py-2">
                    </div>
                </div>
                
                <div class="col-span-2">
                    <div class="flex justify-between items-center mb-2">
                        <label class="block text-sm font-medium text-gray-700">Description (Optional)</label>
                        <button type="button" onclick="generateCertDescription()" class="text-xs bg-purple-100 text-purple-700 px-3 py-1 rounded hover:bg-purple-200">
                            <i class="fas fa-magic"></i> Generate with AI
                        </button>
                    </div>
                    <textarea id="cert_description" name="description" rows="3" 
                              placeholder="Brief description of the certificate" 
                              class="w-full border border-gray-300 rounded-md px-3 py-2"></textarea>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Certificate Image</label>
                    <input type="file" name="image" accept="image/*" 
                           class="w-full border border-gray-300 rounded-md px-3 py-2">
                    <p class="text-xs text-gray-500 mt-1">Upload a screenshot or image of your certificate</p>
                </div>
            </div>
            
            <div class="flex justify-end space-x-2 mt-6">
                <button type="button" onclick="document.getElementById('addCertModal').classList.add('hidden')" 
                        class="bg-gray-300 text-gray-700 px-4 py-2 rounded-md">Cancel</button>
                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-md">
                    <i class="fas fa-plus"></i> Add Certificate
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function generateCertDescription() {
    const titleInput = document.querySelector('input[name="title"]');
    const issuerInput = document.querySelector('input[name="issuer"]');
    const descTextarea = document.getElementById('cert_description');
    
    if (!titleInput.value || !issuerInput.value) {
        alert('Please enter Certificate Title and Issuing Organization first');
        return;
    }
    
    const button = event.target.closest('button');
    button.disabled = true;
    button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating...';
    
    descTextarea.value = ''; // Clear previous content
    let generatedText = '';
    
    const url = `/ModernPortFolio/admin/api/generate_stream.php?type=certificate&data=${encodeURIComponent(titleInput.value)}`;
    
    const eventSource = new EventSource(url);
    
    eventSource.onmessage = function(event) {
        try {
            const data = JSON.parse(event.data);
            
            if (data.error) {
                alert('Error: ' + data.error);
                button.innerHTML = '<i class="fas fa-magic"></i> Generate with AI';
                button.disabled = false;
                eventSource.close();
            } else if (data.chunk) {
                // Append streamed chunk
                generatedText += data.chunk;
                descTextarea.value = generatedText;
                descTextarea.scrollTop = descTextarea.scrollHeight;
            } else if (data.complete) {
                // Streaming complete
                button.innerHTML = '<i class="fas fa-magic"></i> Generate with AI';
                button.disabled = false;
                eventSource.close();
            }
        } catch (err) {
            console.error('Parse error:', err, 'Raw data:', event.data);
        }
    };
    
    eventSource.onerror = function(error) {
        console.error('EventSource error:', error);
        alert('Error generating description');
        button.innerHTML = '<i class="fas fa-magic"></i> Generate with AI';
        button.disabled = false;
        eventSource.close();
    };
}

function openEditCertificateModal(certId, title, issuer, issue_date, description) {
    document.getElementById('editCertId').value = certId;
    document.getElementById('editCertTitle').value = title;
    document.getElementById('editCertIssuer').value = issuer;
    document.getElementById('editCertDate').value = issue_date;
    document.getElementById('editCertDescription').value = description;
    document.getElementById('editCertModal').classList.remove('hidden');
}

</script>

<?php require_once __DIR__ . '/../includes/chatbot_widget.php'; ?>

<?php include 'includes/footer.php'; ?>
