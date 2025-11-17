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
    
    if ($action === 'add_category') {
        $name = sanitize($_POST['name']);
        $icon = null;
        
        // Handle custom icon upload for category
        if (isset($_FILES['category_icon']) && $_FILES['category_icon']['error'] === 0) {
            $allowed = ['png', 'svg'];
            $filename = $_FILES['category_icon']['name'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            
            if (in_array($ext, $allowed)) {
                $uploadDir = __DIR__ . '/../uploads/skill-icons/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                
                $newFilename = 'category_icon_' . time() . '.' . $ext;
                $uploadPath = $uploadDir . $newFilename;
                
                if (move_uploaded_file($_FILES['category_icon']['tmp_name'], $uploadPath)) {
                    $icon = 'uploads/skill-icons/' . $newFilename;
                }
            }
        }
        
        $stmt = $db->prepare("INSERT INTO skill_categories (name, icon) VALUES (?, ?)");
        $stmt->execute([$name, $icon]);
        
        // Redirect to prevent duplicate submission on refresh
        header('Location: ' . ADMIN_URL . 'skills.php');
        exit;
    }
    
    if ($action === 'edit_category') {
        $id = (int)$_POST['id'];
        $name = sanitize($_POST['name']);
        $stmt = $db->prepare("UPDATE skill_categories SET name = ? WHERE id = ?");
        $stmt->execute([$name, $id]);
        
        // Redirect to prevent duplicate submission on refresh
        header('Location: ' . ADMIN_URL . 'skills.php');
        exit;
    }
    
    if ($action === 'delete_category') {
        $id = (int)$_POST['id'];
        
        // Check if category has skills
        $stmt = $db->prepare("SELECT COUNT(*) as count FROM skills WHERE category_id = ?");
        $stmt->execute([$id]);
        $result = $stmt->fetch();
        
        if ($result['count'] > 0) {
            $error = 'Cannot delete category with existing skills. Please delete or move the skills first.';
        } else {
            // Delete the category
            $stmt = $db->prepare("DELETE FROM skill_categories WHERE id = ?");
            $stmt->execute([$id]);
            
            // Redirect to prevent duplicate submission on refresh
            header('Location: ' . ADMIN_URL . 'skills.php');
            exit;
        }
    }
    
    if ($action === 'add_skill') {
        $category_id = (int)$_POST['category_id'];
        $name = sanitize($_POST['name']);
        $proficiency = (int)$_POST['proficiency'];
        $icon = sanitize($_POST['icon'] ?? 'fas fa-code');
        
        // Handle custom icon upload
        if (isset($_FILES['icon_file']) && $_FILES['icon_file']['error'] === 0) {
            $allowed = ['png', 'svg'];
            $filename = $_FILES['icon_file']['name'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            
            if (in_array($ext, $allowed)) {
                $uploadDir = __DIR__ . '/../uploads/skill-icons/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                
                $newFilename = 'skill_icon_' . time() . '.' . $ext;
                $uploadPath = $uploadDir . $newFilename;
                
                if (move_uploaded_file($_FILES['icon_file']['tmp_name'], $uploadPath)) {
                    $icon = 'uploads/skill-icons/' . $newFilename;
                }
            }
        }
        
        // AI generate summary
        require_once __DIR__ . '/../includes/AI.php';
        $ai = new AI();
        $summary = $ai->generateSkillSummary($name, '');
        
        $stmt = $db->prepare("INSERT INTO skills (category_id, name, icon, proficiency, summary) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$category_id, $name, $icon, $proficiency, $summary]);
        $success = 'Skill added successfully';
        
        // Redirect to refresh the page
        header('Location: ' . $_SERVER['REQUEST_URI']);
        exit;
    }
    
    if ($action === 'edit_skill') {
        $id = (int)$_POST['id'];
        $name = sanitize($_POST['name']);
        $proficiency = (int)$_POST['proficiency'];
        
        // Auto-select icon based on skill name
        $iconMap = [
            'php' => 'fab fa-php', 'javascript' => 'fab fa-js', 'python' => 'fab fa-python',
            'react' => 'fab fa-react', 'vue' => 'fab fa-vuejs', 'angular' => 'fab fa-angular',
            'node' => 'fab fa-node', 'laravel' => 'fab fa-laravel', 'wordpress' => 'fab fa-wordpress',
            'html' => 'fab fa-html5', 'css' => 'fab fa-css3', 'bootstrap' => 'fab fa-bootstrap',
            'tailwind' => 'fas fa-wind', 'git' => 'fab fa-git-alt', 'github' => 'fab fa-github',
            'docker' => 'fab fa-docker', 'aws' => 'fab fa-aws', 'linux' => 'fab fa-linux'
        ];
        
        $icon = 'fas fa-code';
        foreach ($iconMap as $key => $value) {
            if (stripos($name, $key) !== false) {
                $icon = $value;
                break;
            }
        }
        
        $stmt = $db->prepare("UPDATE skills SET name = ?, icon = ?, proficiency = ? WHERE id = ?");
        $stmt->execute([$name, $icon, $proficiency, $id]);
        $success = 'Skill updated successfully';
        
        // Redirect to refresh the page
        header('Location: ' . $_SERVER['REQUEST_URI']);
        exit;
    }
    
    if ($action === 'delete_skill') {
        $id = (int)$_POST['id'];
        $stmt = $db->prepare("DELETE FROM skills WHERE id = ?");
        $stmt->execute([$id]);
        $success = 'Skill deleted successfully';
        
        // Redirect to refresh the page
        header('Location: ' . $_SERVER['REQUEST_URI']);
        exit;
    }
}

// Get categories and skills
$stmt = $db->query("SELECT * FROM skill_categories ORDER BY display_order");
$categories = $stmt->fetchAll();

// Deduplicate categories by ID
$uniqueCategories = [];
$seenIds = [];
foreach ($categories as $cat) {
    if (!in_array($cat['id'], $seenIds)) {
        $uniqueCategories[] = $cat;
        $seenIds[] = $cat['id'];
    }
}
$categories = $uniqueCategories;

$stmt = $db->query("SELECT s.*, sc.name as category_name FROM skills s LEFT JOIN skill_categories sc ON s.category_id = sc.id ORDER BY s.category_id, s.display_order");
$skills = $stmt->fetchAll();

$pageTitle = 'Skills Manager';
include 'includes/header.php';
?>

<div class="py-6">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 md:px-8">
        <div class="flex justify-between items-center">
            <h1 class="text-2xl font-semibold text-gray-900">Skills Manager</h1>
            <button onclick="document.getElementById('addCategoryModal').classList.remove('hidden')" 
                    class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700">
                <i class="fas fa-plus"></i> Add Category
            </button>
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
        
        <?php foreach ($categories as $category): ?>
            <div class="bg-white shadow rounded-lg mb-6">
                <div class="px-6 py-4 border-b border-gray-200 flex justify-between items-center">
                    <div class="flex items-center">
                        <?php if (!empty($category['icon'])): ?>
                            <?php if (strpos($category['icon'], 'uploads/') === 0): ?>
                                <img src="<?= BASE_URL . $category['icon'] ?>" alt="<?= $category['name'] ?>" class="w-8 h-8 mr-3" onerror="this.style.display='none'">
                            <?php else: ?>
                                <i class="<?= $category['icon'] ?> text-2xl mr-3"></i>
                            <?php endif; ?>
                        <?php endif; ?>
                        <h3 class="text-lg font-medium text-gray-900"><?= $category['name'] ?></h3>
                    </div>
                    <div class="space-x-2">
                        <button onclick="openEditCategoryModal(<?= $category['id'] ?>, '<?= htmlspecialchars(addslashes($category['name'])) ?>')" 
                                class="bg-yellow-600 text-white px-3 py-1 rounded-md hover:bg-yellow-700 text-sm">
                            <i class="fas fa-edit"></i> Edit
                        </button>
                        <button onclick="openAddSkillModal(<?= $category['id'] ?>, '<?= htmlspecialchars($category['name']) ?>')" 
                                class="bg-green-600 text-white px-3 py-1 rounded-md hover:bg-green-700 text-sm">
                            <i class="fas fa-plus"></i> Add Skill
                        </button>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this category? (Skills must be deleted first)');">
                            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                            <input type="hidden" name="action" value="delete_category">
                            <input type="hidden" name="id" value="<?= $category['id'] ?>">
                            <button type="submit" class="bg-red-600 text-white px-3 py-1 rounded-md hover:bg-red-700 text-sm">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </form>
                    </div>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <?php 
                        $categorySkills = array_filter($skills, fn($s) => $s['category_id'] == $category['id']);
                        foreach ($categorySkills as $skill): 
                        ?>
                            <div class="border rounded-lg p-4 hover:shadow-md transition">
                                <div class="flex items-start justify-between">
                                    <div class="flex items-center flex-1">
                                        <i class="<?= $skill['icon'] ?> text-2xl text-blue-600 mr-3"></i>
                                        <div class="flex-1">
                                            <h4 class="font-medium text-gray-900"><?= $skill['name'] ?></h4>
                                            <div class="mt-2">
                                                <div class="w-full bg-gray-200 rounded-full h-2">
                                                    <div class="bg-blue-600 h-2 rounded-full" style="width: <?= $skill['proficiency'] ?>%"></div>
                                                </div>
                                                <span class="text-xs text-gray-500"><?= $skill['proficiency'] ?>%</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="flex space-x-2 ml-2">
                                        <button onclick="openEditSkillModal(<?= $skill['id'] ?>, '<?= htmlspecialchars(addslashes($skill['name'])) ?>', <?= $skill['proficiency'] ?>)" 
                                                class="text-yellow-600 hover:text-yellow-800" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this skill?');">
                                            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                                            <input type="hidden" name="action" value="delete_skill">
                                            <input type="hidden" name="id" value="<?= $skill['id'] ?>">
                                            <button type="submit" class="text-red-600 hover:text-red-800" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                                <?php if ($skill['summary']): ?>
                                    <p class="text-xs text-gray-600 mt-2 leading-relaxed"><?= formatMarkdown(substr($skill['summary'], 0, 100)) ?>...</p>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Add Category Modal -->
<div id="addCategoryModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <h3 class="text-lg font-medium mb-4">Add Skill Category</h3>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
            <input type="hidden" name="action" value="add_category">
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Category Name</label>
                <input type="text" name="name" required class="w-full border border-gray-300 rounded-md px-3 py-2">
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Category Icon (PNG/SVG)</label>
                <input type="file" name="category_icon" accept=".png,.svg" class="w-full border border-gray-300 rounded-md px-3 py-2">
                <p class="text-xs text-gray-500 mt-1">Optional: Upload PNG or SVG file</p>
            </div>
            <div class="flex justify-end space-x-2">
                <button type="button" onclick="document.getElementById('addCategoryModal').classList.add('hidden')" 
                        class="bg-gray-300 text-gray-700 px-4 py-2 rounded-md">Cancel</button>
                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-md">Add</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Category Modal -->
<div id="editCategoryModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <h3 class="text-lg font-medium mb-4">Edit Skill Category</h3>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
            <input type="hidden" name="action" value="edit_category">
            <input type="hidden" name="id" id="editCategoryId">
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Category Name</label>
                <input type="text" name="name" id="editCategoryName" required class="w-full border border-gray-300 rounded-md px-3 py-2">
            </div>
            <div class="flex justify-end space-x-2">
                <button type="button" onclick="document.getElementById('editCategoryModal').classList.add('hidden')" 
                        class="bg-gray-300 text-gray-700 px-4 py-2 rounded-md">Cancel</button>
                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-md">Update</button>
            </div>
        </form>
    </div>
</div>

<!-- Add Skill Modal -->
<div id="addSkillModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-full max-w-md shadow-lg rounded-md bg-white max-h-96 overflow-y-auto">
        <h3 class="text-lg font-medium mb-4">Add Skill to <span id="categoryName"></span></h3>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
            <input type="hidden" name="action" value="add_skill">
            <input type="hidden" name="category_id" id="categoryId">
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Skill Name</label>
                <input type="text" name="name" id="skill_name" required class="w-full border border-gray-300 rounded-md px-3 py-2">
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Proficiency (%)</label>
                <input type="number" name="proficiency" min="0" max="100" value="80" required 
                       class="w-full border border-gray-300 rounded-md px-3 py-2">
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Upload Custom Icon (PNG/SVG)</label>
                <input type="file" name="icon_file" accept=".png,.svg" class="w-full border border-gray-300 rounded-md px-3 py-2">
                <p class="text-xs text-gray-500 mt-1">Optional: Upload PNG or SVG file (max 2MB)</p>
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Or Select Font Icon</label>
                <div class="grid grid-cols-6 gap-2 border border-gray-300 rounded-md p-3 max-h-40 overflow-y-auto">
                    <input type="hidden" name="icon" id="selected_icon" value="fas fa-code">
                    <button type="button" class="icon-btn p-2 rounded hover:bg-blue-100 border-2 border-transparent" data-icon="fas fa-code" onclick="selectIcon(this, 'fas fa-code')" title="Code">
                        <i class="fas fa-code text-xl"></i>
                    </button>
                    <button type="button" class="icon-btn p-2 rounded hover:bg-blue-100 border-2 border-transparent" data-icon="fab fa-php" onclick="selectIcon(this, 'fab fa-php')" title="PHP">
                        <i class="fab fa-php text-xl"></i>
                    </button>
                    <button type="button" class="icon-btn p-2 rounded hover:bg-blue-100 border-2 border-transparent" data-icon="fab fa-js" onclick="selectIcon(this, 'fab fa-js')" title="JavaScript">
                        <i class="fab fa-js text-xl"></i>
                    </button>
                    <button type="button" class="icon-btn p-2 rounded hover:bg-blue-100 border-2 border-transparent" data-icon="fab fa-python" onclick="selectIcon(this, 'fab fa-python')" title="Python">
                        <i class="fab fa-python text-xl"></i>
                    </button>
                    <button type="button" class="icon-btn p-2 rounded hover:bg-blue-100 border-2 border-transparent" data-icon="fab fa-react" onclick="selectIcon(this, 'fab fa-react')" title="React">
                        <i class="fab fa-react text-xl"></i>
                    </button>
                    <button type="button" class="icon-btn p-2 rounded hover:bg-blue-100 border-2 border-transparent" data-icon="fab fa-vuejs" onclick="selectIcon(this, 'fab fa-vuejs')" title="Vue">
                        <i class="fab fa-vuejs text-xl"></i>
                    </button>
                    <button type="button" class="icon-btn p-2 rounded hover:bg-blue-100 border-2 border-transparent" data-icon="fab fa-angular" onclick="selectIcon(this, 'fab fa-angular')" title="Angular">
                        <i class="fab fa-angular text-xl"></i>
                    </button>
                    <button type="button" class="icon-btn p-2 rounded hover:bg-blue-100 border-2 border-transparent" data-icon="fab fa-node" onclick="selectIcon(this, 'fab fa-node')" title="Node.js">
                        <i class="fab fa-node text-xl"></i>
                    </button>
                    <button type="button" class="icon-btn p-2 rounded hover:bg-blue-100 border-2 border-transparent" data-icon="fab fa-laravel" onclick="selectIcon(this, 'fab fa-laravel')" title="Laravel">
                        <i class="fab fa-laravel text-xl"></i>
                    </button>
                    <button type="button" class="icon-btn p-2 rounded hover:bg-blue-100 border-2 border-transparent" data-icon="fab fa-html5" onclick="selectIcon(this, 'fab fa-html5')" title="HTML5">
                        <i class="fab fa-html5 text-xl"></i>
                    </button>
                    <button type="button" class="icon-btn p-2 rounded hover:bg-blue-100 border-2 border-transparent" data-icon="fab fa-css3" onclick="selectIcon(this, 'fab fa-css3')" title="CSS3">
                        <i class="fab fa-css3 text-xl"></i>
                    </button>
                    <button type="button" class="icon-btn p-2 rounded hover:bg-blue-100 border-2 border-transparent" data-icon="fab fa-bootstrap" onclick="selectIcon(this, 'fab fa-bootstrap')" title="Bootstrap">
                        <i class="fab fa-bootstrap text-xl"></i>
                    </button>
                    <button type="button" class="icon-btn p-2 rounded hover:bg-blue-100 border-2 border-transparent" data-icon="fas fa-wind" onclick="selectIcon(this, 'fas fa-wind')" title="Tailwind">
                        <i class="fas fa-wind text-xl"></i>
                    </button>
                    <button type="button" class="icon-btn p-2 rounded hover:bg-blue-100 border-2 border-transparent" data-icon="fab fa-git-alt" onclick="selectIcon(this, 'fab fa-git-alt')" title="Git">
                        <i class="fab fa-git-alt text-xl"></i>
                    </button>
                    <button type="button" class="icon-btn p-2 rounded hover:bg-blue-100 border-2 border-transparent" data-icon="fab fa-github" onclick="selectIcon(this, 'fab fa-github')" title="GitHub">
                        <i class="fab fa-github text-xl"></i>
                    </button>
                    <button type="button" class="icon-btn p-2 rounded hover:bg-blue-100 border-2 border-transparent" data-icon="fab fa-docker" onclick="selectIcon(this, 'fab fa-docker')" title="Docker">
                        <i class="fab fa-docker text-xl"></i>
                    </button>
                    <button type="button" class="icon-btn p-2 rounded hover:bg-blue-100 border-2 border-transparent" data-icon="fab fa-aws" onclick="selectIcon(this, 'fab fa-aws')" title="AWS">
                        <i class="fab fa-aws text-xl"></i>
                    </button>
                    <button type="button" class="icon-btn p-2 rounded hover:bg-blue-100 border-2 border-transparent" data-icon="fab fa-linux" onclick="selectIcon(this, 'fab fa-linux')" title="Linux">
                        <i class="fab fa-linux text-xl"></i>
                    </button>
                    <button type="button" class="icon-btn p-2 rounded hover:bg-blue-100 border-2 border-transparent" data-icon="fas fa-database" onclick="selectIcon(this, 'fas fa-database')" title="Database">
                        <i class="fas fa-database text-xl"></i>
                    </button>
                </div>
            </div>
            <div class="flex justify-end space-x-2">
                <button type="button" onclick="generateSkillSummary()" class="text-xs bg-purple-100 text-purple-700 px-3 py-2 rounded hover:bg-purple-200">
                    <i class="fas fa-magic"></i> AI Summary
                </button>
                <button type="button" onclick="document.getElementById('addSkillModal').classList.add('hidden')" 
                        class="bg-gray-300 text-gray-700 px-4 py-2 rounded-md">Cancel</button>
                <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded-md">Add Skill</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Skill Modal -->
<div id="editSkillModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <h3 class="text-lg font-medium mb-4">Edit Skill</h3>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
            <input type="hidden" name="action" value="edit_skill">
            <input type="hidden" name="id" id="editSkillId">
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Skill Name</label>
                <input type="text" name="name" id="editSkillName" required class="w-full border border-gray-300 rounded-md px-3 py-2">
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Proficiency (%)</label>
                <input type="number" name="proficiency" id="editSkillProficiency" min="0" max="100" required 
                       class="w-full border border-gray-300 rounded-md px-3 py-2">
            </div>
            <div class="flex justify-end space-x-2">
                <button type="button" onclick="document.getElementById('editSkillModal').classList.add('hidden')" 
                        class="bg-gray-300 text-gray-700 px-4 py-2 rounded-md">Cancel</button>
                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-md">Update Skill</button>
            </div>
        </form>
    </div>
</div>

<script>
function selectIcon(button, iconClass) {
    // Remove active state from all icon buttons
    document.querySelectorAll('.icon-btn').forEach(btn => {
        btn.classList.remove('border-blue-600', 'bg-blue-50');
        btn.classList.add('border-transparent');
    });
    
    // Add active state to clicked button
    button.classList.remove('border-transparent');
    button.classList.add('border-blue-600', 'bg-blue-50');
    
    // Update hidden input
    document.getElementById('selected_icon').value = iconClass;
}

function openAddSkillModal(categoryId, categoryName) {
    document.getElementById('categoryId').value = categoryId;
    document.getElementById('categoryName').textContent = categoryName;
    document.getElementById('skill_name').value = '';
    document.getElementById('selected_icon').value = 'fas fa-code';
    
    // Reset icon selection
    document.querySelectorAll('.icon-btn').forEach(btn => {
        btn.classList.remove('border-blue-600', 'bg-blue-50');
        btn.classList.add('border-transparent');
    });
    document.querySelector('[data-icon="fas fa-code"]').classList.add('border-blue-600', 'bg-blue-50');
    
    document.getElementById('addSkillModal').classList.remove('hidden');
}

function openEditCategoryModal(categoryId, categoryName) {
    document.getElementById('editCategoryId').value = categoryId;
    document.getElementById('editCategoryName').value = categoryName;
    document.getElementById('editCategoryModal').classList.remove('hidden');
}

function openEditSkillModal(skillId, skillName, proficiency) {
    document.getElementById('editSkillId').value = skillId;
    document.getElementById('editSkillName').value = skillName;
    document.getElementById('editSkillProficiency').value = proficiency;
    document.getElementById('editSkillModal').classList.remove('hidden');
}

function generateSkillSummary() {
    const skillInput = document.getElementById('skill_name');
    
    if (!skillInput.value) {
        alert('Please enter Skill Name first');
        return;
    }
    
    const button = event.target.closest('button');
    button.disabled = true;
    button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating...';
    
    let generatedText = '';
    const url = `/ModernPortFolio/admin/api/generate_stream.php?type=skill&data=${encodeURIComponent(skillInput.value)}`;
    
    const eventSource = new EventSource(url);
    let summaryShown = false;
    
    eventSource.onmessage = function(event) {
        try {
            const data = JSON.parse(event.data);
            
            if (data.error) {
                alert('Error: ' + data.error);
                button.innerHTML = '<i class="fas fa-magic"></i> AI Summary';
                button.disabled = false;
                eventSource.close();
            } else if (data.chunk) {
                generatedText += data.chunk;
                if (!summaryShown) {
                    alert(generatedText);
                    summaryShown = true;
                }
            } else if (data.complete) {
                if (!summaryShown) {
                    alert(generatedText);
                }
                button.innerHTML = '<i class="fas fa-magic"></i> AI Summary';
                button.disabled = false;
                eventSource.close();
            }
        } catch (err) {
            console.error('Parse error:', err);
        }
    };
    
    eventSource.onerror = function(error) {
        console.error('EventSource error:', error);
        alert('Error generating summary');
        button.innerHTML = '<i class="fas fa-magic"></i> AI Summary';
        button.disabled = false;
        eventSource.close();
    };
}
</script>

<?php require_once __DIR__ . '/../includes/chatbot_widget.php'; ?>

<?php include 'includes/footer.php'; ?>
