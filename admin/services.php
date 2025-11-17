<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/MarkdownFormatter.php';
requireLogin();

$database = new Database();
$db = $database->getConnection();

$success = '';
$error = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_service') {
        $title = sanitize($_POST['title']);
        $summary = sanitize($_POST['summary']);
        $price = sanitize($_POST['price']);
        $duration = sanitize($_POST['duration']);
        
        // Auto-select icon
        $iconMap = [
            'web' => 'fas fa-globe', 'design' => 'fas fa-palette', 'mobile' => 'fas fa-mobile',
            'seo' => 'fas fa-search', 'consulting' => 'fas fa-handshake', 'development' => 'fas fa-code',
            'marketing' => 'fas fa-bullhorn', 'database' => 'fas fa-database', 'cloud' => 'fas fa-cloud'
        ];
        
        $icon = 'fas fa-briefcase';
        foreach ($iconMap as $key => $value) {
            if (stripos($title, $key) !== false) {
                $icon = $value;
                break;
            }
        }
        
        // AI generate description
        require_once __DIR__ . '/../includes/AI.php';
        $ai = new AI();
        $description = $ai->generateServiceDescription($title, $summary);
        
        // Handle image upload
        $imagePath = null;
        if (isset($_FILES['service_image']) && $_FILES['service_image']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['service_image'];
            $fileType = mime_content_type($file['tmp_name']);
            
            if (in_array($fileType, ALLOWED_IMAGE_TYPES) && $file['size'] <= MAX_IMAGE_SIZE) {
                $fileName = 'service_' . time() . '_' . basename($file['name']);
                $uploadPath = SERVICE_UPLOAD . $fileName;
                
                if (!is_dir(SERVICE_UPLOAD)) {
                    mkdir(SERVICE_UPLOAD, 0755, true);
                }
                
                if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                    $imagePath = 'uploads/services/' . $fileName;
                }
            }
        }
        
        // Check if image column exists
        $checkColumn = $db->query("SHOW COLUMNS FROM services LIKE 'image'");
        $imageColumnExists = $checkColumn && $checkColumn->rowCount() > 0;
        
        // Insert with or without image column based on existence
        if ($imageColumnExists) {
            $stmt = $db->prepare("INSERT INTO services (title, icon, summary, description, price, duration, image) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$title, $icon, $summary, $description, $price, $duration, $imagePath]);
        } else {
            $stmt = $db->prepare("INSERT INTO services (title, icon, summary, description, price, duration) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$title, $icon, $summary, $description, $price, $duration]);
        }
        
        // Get the newly inserted service
        $serviceId = $db->lastInsertId();
        $stmt = $db->prepare("SELECT * FROM services WHERE id = ?");
        $stmt->execute([$serviceId]);
        $newService = $stmt->fetch();
        
        // Notify subscribers about new service
        require_once __DIR__ . '/../includes/Email.php';
        $emailService = new Email();
        $emailService->notifySubscribersNewService($newService);
        
        $success = 'Service added successfully and subscribers notified!';
        
        // Redirect to refresh the page and reload services
        header('Location: ' . $_SERVER['REQUEST_URI']);
        exit;
    }
    
    if ($action === 'toggle_service_status') {
        $id = (int)$_POST['id'];
        
        // Get current status
        $stmt = $db->prepare("SELECT is_active FROM services WHERE id = ?");
        $stmt->execute([$id]);
        $service = $stmt->fetch();
        
        if ($service) {
            $newStatus = $service['is_active'] ? 0 : 1;
            $stmt = $db->prepare("UPDATE services SET is_active = ? WHERE id = ?");
            $stmt->execute([$newStatus, $id]);
            $success = 'Service status updated successfully';
        }
        
        // Redirect to refresh the page
        header('Location: ' . $_SERVER['REQUEST_URI']);
        exit;
    }
    
    if ($action === 'delete_service') {
        $id = (int)$_POST['id'];
        $stmt = $db->prepare("DELETE FROM services WHERE id = ?");
        $stmt->execute([$id]);
        $success = 'Service deleted successfully';
        
        // Redirect to refresh the page
        header('Location: ' . $_SERVER['REQUEST_URI']);
        exit;
    }
    
    if ($action === 'edit_service') {
        $id = (int)$_POST['id'];
        $title = sanitize($_POST['title']);
        $summary = sanitize($_POST['summary']);
        $price = sanitize($_POST['price']);
        $duration = sanitize($_POST['duration']);
        
        // Auto-select icon
        $iconMap = [
            'web' => 'fas fa-globe', 'design' => 'fas fa-palette', 'mobile' => 'fas fa-mobile',
            'seo' => 'fas fa-search', 'consulting' => 'fas fa-handshake', 'development' => 'fas fa-code',
            'marketing' => 'fas fa-bullhorn', 'database' => 'fas fa-database', 'cloud' => 'fas fa-cloud'
        ];
        
        $icon = 'fas fa-briefcase';
        foreach ($iconMap as $key => $value) {
            if (stripos($title, $key) !== false) {
                $icon = $value;
                break;
            }
        }
        
        // Handle image upload
        $imagePath = null;
        if (isset($_FILES['service_image']) && $_FILES['service_image']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['service_image'];
            $fileType = mime_content_type($file['tmp_name']);
            
            if (in_array($fileType, ALLOWED_IMAGE_TYPES) && $file['size'] <= MAX_IMAGE_SIZE) {
                $fileName = 'service_' . time() . '_' . basename($file['name']);
                $uploadPath = SERVICE_UPLOAD . $fileName;
                
                if (!is_dir(SERVICE_UPLOAD)) {
                    mkdir(SERVICE_UPLOAD, 0755, true);
                }
                
                if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                    $imagePath = 'uploads/services/' . $fileName;
                }
            }
        }
        
        if ($imagePath) {
            $stmt = $db->prepare("UPDATE services SET title = ?, icon = ?, summary = ?, price = ?, duration = ?, image = ? WHERE id = ?");
            $stmt->execute([$title, $icon, $summary, $price, $duration, $imagePath, $id]);
        } else {
            $stmt = $db->prepare("UPDATE services SET title = ?, icon = ?, summary = ?, price = ?, duration = ? WHERE id = ?");
            $stmt->execute([$title, $icon, $summary, $price, $duration, $id]);
        }
        
        $success = 'Service updated successfully';
        
        // Redirect to refresh the page
        header('Location: ' . $_SERVER['REQUEST_URI']);
        exit;
    }
    
    if ($action === 'toggle_active') {
        $id = (int)$_POST['id'];
        $stmt = $db->prepare("UPDATE services SET is_active = NOT is_active WHERE id = ?");
        $stmt->execute([$id]);
        $success = 'Service status updated';
    }
}

// Get all services
$stmt = $db->query("SELECT * FROM services ORDER BY display_order, created_at DESC");
$services = $stmt->fetchAll();

$pageTitle = 'Services Manager';
include 'includes/header.php';
?>

<div class="py-6">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 md:px-8">
        <div class="flex justify-between items-center">
            <h1 class="text-2xl font-semibold text-gray-900">Services Manager</h1>
            <button onclick="document.getElementById('addServiceModal').classList.remove('hidden')" 
                    class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700">
                <i class="fas fa-plus"></i> Add Service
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
            <?php foreach ($services as $service): ?>
                <div class="bg-white rounded-lg shadow-lg overflow-hidden">
                    <?php if (!empty($service['image'])): ?>
                        <div class="relative bg-gray-200 overflow-hidden" style="aspect-ratio: 2/1;">
                            <img src="<?= BASE_URL . htmlspecialchars($service['image']) ?>" alt="<?= htmlspecialchars($service['title']) ?>" class="w-full h-full object-cover">
                        </div>
                    <?php else: ?>
                        <div class="bg-gradient-to-br from-blue-400 to-blue-600 flex items-center justify-center" style="aspect-ratio: 2/1;">
                            <i class="<?= htmlspecialchars($service['icon']) ?> text-6xl text-white opacity-50"></i>
                        </div>
                    <?php endif; ?>
                    
                    <div class="p-6">
                        <div class="flex items-start justify-between mb-4">
                            <div class="flex items-center">
                                <i class="<?= htmlspecialchars($service['icon']) ?> text-3xl text-blue-600 mr-3"></i>
                                <h3 class="text-lg font-bold text-gray-900"><?= htmlspecialchars($service['title']) ?></h3>
                            </div>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?= $service['is_active'] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                                <?= $service['is_active'] ? 'Active' : 'Inactive' ?>
                            </span>
                        </div>
                        
                        <p class="text-gray-600 text-sm mb-4 leading-relaxed"><?= formatMarkdown($service['summary']) ?></p>
                        
                        <?php if ($service['price']): ?>
                            <p class="text-sm text-gray-700 mb-2">
                                <i class="fas fa-tag text-blue-600"></i> 
                                <strong>Price:</strong> <?= htmlspecialchars($service['price']) ?>
                            </p>
                        <?php endif; ?>
                        
                        <?php if ($service['duration']): ?>
                            <p class="text-sm text-gray-700 mb-4">
                                <i class="fas fa-clock text-blue-600"></i> 
                                <strong>Duration:</strong> <?= htmlspecialchars($service['duration']) ?>
                            </p>
                        <?php endif; ?>
                        
                        <div class="flex space-x-2 pt-4 border-t flex-wrap gap-2">
                            <button type="button" class="bg-yellow-500 text-white px-3 py-2 rounded-md hover:bg-yellow-600 text-sm edit-btn" 
                                    data-id="<?= $service['id'] ?>" 
                                    data-title="<?= htmlspecialchars($service['title']) ?>" 
                                    data-summary="<?= htmlspecialchars($service['summary']) ?>" 
                                    data-price="<?= htmlspecialchars($service['price']) ?>" 
                                    data-duration="<?= htmlspecialchars($service['duration']) ?>">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                            <button type="button" class="bg-purple-600 text-white px-3 py-2 rounded-md hover:bg-purple-700 text-sm ai-image-btn" 
                                    data-id="<?= $service['id'] ?>" 
                                    data-title="<?= htmlspecialchars($service['title']) ?>" 
                                    data-summary="<?= htmlspecialchars($service['summary']) ?>">
                                <i class="fas fa-image"></i> AI Image
                            </button>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                                <input type="hidden" name="action" value="toggle_service_status">
                                <input type="hidden" name="id" value="<?= $service['id'] ?>">
                                <button type="submit" class="<?= $service['is_active'] ? 'bg-orange-500 hover:bg-orange-600' : 'bg-green-600 hover:bg-green-700' ?> text-white px-3 py-2 rounded-md text-sm">
                                    <i class="<?= $service['is_active'] ? 'fas fa-eye-slash' : 'fas fa-eye' ?>"></i> <?= $service['is_active'] ? 'Deactivate' : 'Activate' ?>
                                </button>
                            </form>
                            <form method="POST" onsubmit="return confirm('Delete this service?')" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                                <input type="hidden" name="action" value="delete_service">
                                <input type="hidden" name="id" value="<?= $service['id'] ?>">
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

<!-- Edit Service Modal -->
<div id="editServiceModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-full max-w-2xl shadow-lg rounded-md bg-white">
        <h3 class="text-lg font-medium mb-4">Edit Service</h3>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
            <input type="hidden" name="action" value="edit_service">
            <input type="hidden" name="id" id="editServiceId">
            
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Service Title *</label>
                    <input type="text" name="title" id="editServiceTitle" required 
                           class="w-full border border-gray-300 rounded-md px-3 py-2">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Brief Summary *</label>
                    <textarea name="summary" id="editServiceSummary" rows="3" required 
                              class="w-full border border-gray-300 rounded-md px-3 py-2"></textarea>
                </div>
                
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Price</label>
                        <input type="text" name="price" id="editServicePrice" placeholder="e.g., $500 - $1000" 
                               class="w-full border border-gray-300 rounded-md px-3 py-2">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Duration</label>
                        <input type="text" name="duration" id="editServiceDuration" placeholder="e.g., 2-4 weeks" 
                               class="w-full border border-gray-300 rounded-md px-3 py-2">
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Service Image (Optional)</label>
                    <input type="file" name="service_image" accept="image/*" 
                           class="w-full border border-gray-300 rounded-md px-3 py-2">
                    <p class="text-xs text-gray-500 mt-1">Upload a new image to replace the current one</p>
                </div>
            </div>
            
            <div class="flex justify-end space-x-2 mt-6">
                <button type="button" onclick="document.getElementById('editServiceModal').classList.add('hidden')" 
                        class="bg-gray-300 text-gray-700 px-4 py-2 rounded-md">Cancel</button>
                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-md">
                    <i class="fas fa-save"></i> Save Changes
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Add Service Modal -->
<div id="addServiceModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-full max-w-2xl shadow-lg rounded-md bg-white">
        <h3 class="text-lg font-medium mb-4">Add New Service</h3>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
            <input type="hidden" name="action" value="add_service">
            
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Service Title *</label>
                    <input type="text" name="title" required 
                           class="w-full border border-gray-300 rounded-md px-3 py-2">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Brief Summary *</label>
                    <div class="flex gap-2">
                        <textarea name="summary" id="service_summary" rows="3" required 
                                  class="flex-1 border border-gray-300 rounded-md px-3 py-2"></textarea>
                        <button type="button" onclick="generateServiceDescription()" class="text-xs bg-purple-100 text-purple-700 px-3 py-2 rounded hover:bg-purple-200 h-fit whitespace-nowrap">
                            <i class="fas fa-magic"></i> Generate with AI
                        </button>
                    </div>
                    <p class="text-xs text-gray-500 mt-1">AI will generate a detailed description based on this summary</p>
                </div>
                
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Price</label>
                        <input type="text" name="price" placeholder="e.g., $500 - $1000" 
                               class="w-full border border-gray-300 rounded-md px-3 py-2">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Duration</label>
                        <input type="text" name="duration" placeholder="e.g., 2-4 weeks" 
                               class="w-full border border-gray-300 rounded-md px-3 py-2">
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Service Image (Optional)</label>
                    <input type="file" name="service_image" accept="image/*" 
                           class="w-full border border-gray-300 rounded-md px-3 py-2">
                    <p class="text-xs text-gray-500 mt-1">Upload an image or use AI to generate one after creating the service</p>
                </div>
            </div>
            
            <div class="flex justify-end space-x-2 mt-6">
                <button type="button" onclick="document.getElementById('addServiceModal').classList.add('hidden')" 
                        class="bg-gray-300 text-gray-700 px-4 py-2 rounded-md">Cancel</button>
                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-md">
                    <i class="fas fa-magic"></i> Add Service (AI-Enhanced)
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function generateServiceDescription() {
    // Get the button that was clicked
    const button = event.target.closest('button');
    
    // Find the closest form to get the correct title and summary inputs
    const form = button.closest('form');
    const titleInput = form.querySelector('input[name="title"]');
    const summaryInput = form.querySelector('textarea[name="summary"]');
    
    if (!titleInput || !titleInput.value.trim()) {
        alert('Please enter Service Title first');
        return;
    }
    
    button.disabled = true;
    const originalHTML = button.innerHTML;
    button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating...';
    
    let generatedText = '';
    const url = `/ModernPortFolio/admin/api/generate_stream.php?type=service&data=${encodeURIComponent(titleInput.value)}`;
    
    const eventSource = new EventSource(url);
    
    eventSource.onmessage = function(event) {
        try {
            const data = JSON.parse(event.data);
            
            if (data.error) {
                alert('Error: ' + data.error);
                button.innerHTML = originalHTML;
                button.disabled = false;
                eventSource.close();
            } else if (data.chunk) {
                generatedText += data.chunk;
            } else if (data.complete) {
                if (summaryInput) {
                    summaryInput.value = generatedText;
                }
                button.innerHTML = originalHTML;
                button.disabled = false;
                eventSource.close();
            }
        } catch (err) {
            console.error('Parse error:', err);
        }
    };
    
    eventSource.onerror = function(error) {
        console.error('EventSource error:', error);
        alert('Error generating description');
        button.innerHTML = originalHTML;
        button.disabled = false;
        eventSource.close();
    };
}

// Event delegation for Edit button
document.addEventListener('click', function(e) {
    if (e.target.closest('.edit-btn')) {
        const button = e.target.closest('.edit-btn');
        const serviceId = button.dataset.id;
        const title = button.dataset.title;
        const summary = button.dataset.summary;
        const price = button.dataset.price;
        const duration = button.dataset.duration;
        
        document.getElementById('editServiceId').value = serviceId;
        document.getElementById('editServiceTitle').value = title;
        document.getElementById('editServiceSummary').value = summary;
        document.getElementById('editServicePrice').value = price;
        document.getElementById('editServiceDuration').value = duration;
        document.getElementById('editServiceModal').classList.remove('hidden');
    }
});

// Event delegation for AI Image button
document.addEventListener('click', function(e) {
    if (e.target.closest('.ai-image-btn')) {
        const button = e.target.closest('.ai-image-btn');
        const serviceId = button.dataset.id;
        const serviceTitle = button.dataset.title;
        const serviceSummary = button.dataset.summary;
        
        if (!confirm('Generate a professional landscape poster for this service?\n\nTitle: ' + serviceTitle)) {
            return;
        }
        
        button.disabled = true;
        const originalHTML = button.innerHTML;
        button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating...';
        
        const formData = new FormData();
        formData.append('service_id', serviceId);
        formData.append('service_title', serviceTitle);
        formData.append('service_summary', serviceSummary);
        
        fetch('/ModernPortFolio/admin/api/generate_gemini_imagen.php', {
            method: 'POST',
            body: formData
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('HTTP error, status = ' + response.status);
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                alert('✓ AI Image generated successfully!\n\nRefreshing page to display the new image...');
                setTimeout(() => {
                    location.reload();
                }, 500);
            } else {
                alert('✗ Error: ' + (data.error || 'Failed to generate image'));
                button.disabled = false;
                button.innerHTML = originalHTML;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('✗ Error generating image:\n' + error.message + '\n\nPlease check:\n1. Gemini API key is configured in Admin Settings\n2. GD library is enabled\n3. uploads/services/ directory exists and is writable');
            button.disabled = false;
            button.innerHTML = originalHTML;
        });
    }
});
</script>

<?php require_once __DIR__ . '/../includes/chatbot_widget.php'; ?>

<?php include 'includes/footer.php'; ?>
