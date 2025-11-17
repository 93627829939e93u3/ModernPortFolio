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
    
    if ($action === 'add_project') {
        $name = sanitize($_POST['title']);
        $description = sanitize($_POST['description']);
        $tech_stack = sanitize($_POST['tech_stack']);
        $github_url = sanitize($_POST['github_url']);
        $live_url = sanitize($_POST['live_url']);
        $category = sanitize($_POST['category']);
        
        // Generate slug
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));
        
        // Handle image upload
        $thumbnail = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
            $uploadDir = __DIR__ . '/../uploads/projects/';
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $filename = uniqid('project_') . '.' . $ext;
            $thumbnail = 'uploads/projects/' . $filename;
            
            move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $filename);
        }
        
        // Handle README upload
        $readmePath = null;
        if (isset($_FILES['readme_file']) && $_FILES['readme_file']['error'] === 0) {
            $ext = strtolower(pathinfo($_FILES['readme_file']['name'], PATHINFO_EXTENSION));
            if ($ext === 'md') {
                $uploadDir = __DIR__ . '/../uploads/projects/';
                if (!file_exists($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $filename = uniqid('readme_') . '.md';
                $readmePath = 'uploads/projects/' . $filename;
                move_uploaded_file($_FILES['readme_file']['tmp_name'], $uploadDir . $filename);
            } else {
                $error = 'Invalid README file type. Only .md files are allowed.';
            }
        }
        
        // AI generate summary
        require_once __DIR__ . '/../includes/AI.php';
        $ai = new AI();
        $summary = $ai->generateProjectSummary($name, $description);
        
        $stmt = $db->prepare("INSERT INTO projects (name, slug, description, summary, tech_stack, thumbnail, github_url, live_url, category, readme_file) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $slug, $description, $summary, $tech_stack, $thumbnail, $github_url, $live_url, $category, $readmePath]);
        
        // Get the newly inserted project
        $projectId = $db->lastInsertId();
        $stmt = $db->prepare("SELECT * FROM projects WHERE id = ?");
        $stmt->execute([$projectId]);
        $newProject = $stmt->fetch();
        
        // Notify subscribers about new project
        require_once __DIR__ . '/../includes/Email.php';
        $emailService = new Email();
        $emailService->notifySubscribersNewProject($newProject);
        
        $success = 'Project added successfully';
        
        // Redirect to refresh the page
        header('Location: ' . $_SERVER['REQUEST_URI']);
        exit;
    }
    
    if ($action === 'edit_project') {
        $id = (int)$_POST['id'];
        $name = sanitize($_POST['title']);
        $description = sanitize($_POST['description']);
        $tech_stack = sanitize($_POST['tech_stack']);
        $github_url = sanitize($_POST['github_url']);
        $live_url = sanitize($_POST['live_url']);
        $category = sanitize($_POST['category']);
        
        // Get current project
        $stmt = $db->prepare("SELECT * FROM projects WHERE id = ?");
        $stmt->execute([$id]);
        $project = $stmt->fetch();
        
        // Generate slug
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));
        
        // Handle image upload
        $thumbnail = $project['thumbnail'];
        if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
            // Delete old image if exists
            if ($project['thumbnail'] && file_exists(__DIR__ . '/../' . $project['thumbnail'])) {
                unlink(__DIR__ . '/../' . $project['thumbnail']);
            }
            
            $uploadDir = __DIR__ . '/../uploads/projects/';
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $filename = uniqid('project_') . '.' . $ext;
            $thumbnail = 'uploads/projects/' . $filename;
            
            move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $filename);
        }
        
        // Handle README upload
        $readmePath = $project['readme_file'];
        if (isset($_FILES['readme_file']) && $_FILES['readme_file']['error'] === 0) {
            $ext = strtolower(pathinfo($_FILES['readme_file']['name'], PATHINFO_EXTENSION));
            if ($ext === 'md') {
                // Delete old README if exists
                if ($project['readme_file'] && file_exists(__DIR__ . '/../' . $project['readme_file'])) {
                    unlink(__DIR__ . '/../' . $project['readme_file']);
                }
                
                $uploadDir = __DIR__ . '/../uploads/projects/';
                if (!file_exists($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $filename = uniqid('readme_') . '.md';
                $readmePath = 'uploads/projects/' . $filename;
                move_uploaded_file($_FILES['readme_file']['tmp_name'], $uploadDir . $filename);
            } else {
                $error = 'Invalid README file type. Only .md files are allowed.';
            }
        }
        
        $stmt = $db->prepare("UPDATE projects SET name = ?, slug = ?, description = ?, tech_stack = ?, thumbnail = ?, github_url = ?, live_url = ?, category = ?, readme_file = ? WHERE id = ?");
        $stmt->execute([$name, $slug, $description, $tech_stack, $thumbnail, $github_url, $live_url, $category, $readmePath, $id]);
        $success = 'Project updated successfully';
        
        // Redirect to refresh the page
        header('Location: ' . $_SERVER['REQUEST_URI']);
        exit;
    }
    
    if ($action === 'delete_project') {
        $id = (int)$_POST['id'];
        
        // Get image path and delete file
        $stmt = $db->prepare("SELECT thumbnail, readme_file FROM projects WHERE id = ?");
        $stmt->execute([$id]);
        $project = $stmt->fetch();
        
        if ($project && $project['thumbnail'] && file_exists(__DIR__ . '/../' . $project['thumbnail'])) {
            unlink(__DIR__ . '/../' . $project['thumbnail']);
        }
        
        // Delete README if exists
        if ($project && $project['readme_file'] && file_exists(__DIR__ . '/../' . $project['readme_file'])) {
            unlink(__DIR__ . '/../' . $project['readme_file']);
        }
        
        $stmt = $db->prepare("DELETE FROM projects WHERE id = ?");
        $stmt->execute([$id]);
        $success = 'Project deleted successfully';
        
        // Redirect to refresh the page
        header('Location: ' . $_SERVER['REQUEST_URI']);
        exit;
    }
    
    if ($action === 'upload_readme') {
        $id = (int)$_POST['project_id'];
        
        // Get current project
        $stmt = $db->prepare("SELECT * FROM projects WHERE id = ?");
        $stmt->execute([$id]);
        $project = $stmt->fetch();
        
        if (!$project) {
            $error = 'Project not found';
        } elseif (isset($_FILES['readme_file']) && $_FILES['readme_file']['error'] === 0) {
            // Validate file is .md
            $ext = strtolower(pathinfo($_FILES['readme_file']['name'], PATHINFO_EXTENSION));
            if ($ext !== 'md') {
                $error = 'Only .md (Markdown) files are allowed';
            } else {
                // Delete old README if exists
                if ($project['readme_file'] && file_exists(__DIR__ . '/../' . $project['readme_file'])) {
                    unlink(__DIR__ . '/../' . $project['readme_file']);
                }
                
                $uploadDir = __DIR__ . '/../uploads/projects/';
                if (!file_exists($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                
                $filename = uniqid('readme_') . '.md';
                $readmePath = 'uploads/projects/' . $filename;
                
                move_uploaded_file($_FILES['readme_file']['tmp_name'], $uploadDir . $filename);
                
                // Update project with README path
                $stmt = $db->prepare("UPDATE projects SET readme_file = ? WHERE id = ?");
                $stmt->execute([$readmePath, $id]);
                
                $success = 'README file uploaded successfully';
            }
        } else {
            $error = 'Please select a file';
        }
    }
    
    if ($action === 'delete_readme') {
        $id = (int)$_POST['project_id'];
        
        // Get current project
        $stmt = $db->prepare("SELECT * FROM projects WHERE id = ?");
        $stmt->execute([$id]);
        $project = $stmt->fetch();
        
        if ($project && $project['readme_file'] && file_exists(__DIR__ . '/../' . $project['readme_file'])) {
            unlink(__DIR__ . '/../' . $project['readme_file']);
        }
        
        // Clear README path
        $stmt = $db->prepare("UPDATE projects SET readme_file = NULL WHERE id = ?");
        $stmt->execute([$id]);
        
        $success = 'README file deleted successfully';
    } // Closing brace for delete_readme action
        
    if ($action === 'delete_project') { // This was the actual delete_project action, but was missing a condition
        $id = (int)$_POST['id'];

        // Get current project
        $stmt = $db->prepare("SELECT * FROM projects WHERE id = ?");
        $stmt->execute([$id]);
        $project = $stmt->fetch();

        // Delete thumbnail if exists
        if ($project['thumbnail'] && file_exists(__DIR__ . '/../' . $project['thumbnail'])) {
            unlink(__DIR__ . '/../' . $project['thumbnail']);
        }

        // Delete README if exists
        if ($project['readme_file'] && file_exists(__DIR__ . '/../' . $project['readme_file'])) {
            unlink(__DIR__ . '/../' . $project['readme_file']);
        }

        $stmt = $db->prepare("DELETE FROM projects WHERE id = ?");
        $stmt->execute([$id]);

        $success = 'Project deleted successfully';
        // Redirect to refresh the page
        header('Location: ' . $_SERVER['REQUEST_URI']);
        exit;
    }
    
    if ($action === 'toggle_featured') {
        $id = (int)$_POST['id'];
        $stmt = $db->prepare("UPDATE projects SET is_featured = NOT is_featured WHERE id = ?");
        $stmt->execute([$id]);
        $success = 'Project featured status updated';
    }
}

// Get all projects
$stmt = $db->query("SELECT * FROM projects ORDER BY is_featured DESC, created_at DESC");
$projects = $stmt->fetchAll();

$pageTitle = 'Projects Manager';
include 'includes/header.php';
?>

<div class="py-6">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 md:px-8">
        <div class="flex justify-between items-center">
            <h1 class="text-2xl font-semibold text-gray-900">Projects Manager</h1>
            <button onclick="document.getElementById('addProjectModal').classList.remove('hidden')" 
                    class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700">
                <i class="fas fa-plus"></i> Add Project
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
            <?php foreach ($projects as $project): ?>
                <div class="bg-white rounded-lg shadow-lg overflow-hidden">
                    <?php if ($project['thumbnail']): ?>
                        <img src="<?= BASE_URL . htmlspecialchars($project['thumbnail']) ?>" 
                             alt="<?= htmlspecialchars($project['name']) ?>" 
                             class="w-full h-48 object-cover">
                    <?php else: ?>
                        <div class="w-full h-48 bg-gray-200 flex items-center justify-center">
                            <i class="fas fa-image text-4xl text-gray-400"></i>
                        </div>
                    <?php endif; ?>
                    
                    <div class="p-6">
                        <div class="flex items-start justify-between mb-3">
                            <h3 class="text-lg font-bold text-gray-900"><?= htmlspecialchars($project['name']) ?></h3>
                            <?php if ($project['is_featured']): ?>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                                    <i class="fas fa-star mr-1"></i> Featured
                                </span>
                            <?php endif; ?>
                        </div>
                        
                        <p class="text-sm text-gray-600 mb-3 leading-relaxed"><?= formatMarkdown(substr($project['description'], 0, 100)) ?>...</p>
                        
                        <?php if ($project['tech_stack']): ?>
                            <div class="flex flex-wrap gap-1 mb-3">
                                <?php foreach (explode(',', $project['tech_stack']) as $tech): ?>
                                    <span class="px-2 py-1 bg-blue-100 text-blue-800 text-xs rounded"><?= htmlspecialchars(trim($tech)) ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="flex items-center space-x-2 mb-4 text-sm">
                            <?php if ($project['github_url']): ?>
                                <a href="<?= htmlspecialchars($project['github_url']) ?>" target="_blank" 
                                   class="text-gray-600 hover:text-blue-600">
                                    <i class="fab fa-github"></i> GitHub
                                </a>
                            <?php endif; ?>
                            <?php if ($project['live_url']): ?>
                                <a href="<?= htmlspecialchars($project['live_url']) ?>" target="_blank" 
                                   class="text-gray-600 hover:text-blue-600">
                                    <i class="fas fa-external-link-alt"></i> Live
                                </a>
                            <?php endif; ?>
                        </div>
                        
                        <div class="flex space-x-2 pt-4 border-t">
                            <a href="<?= BASE_URL ?>project.php?slug=<?= htmlspecialchars($project['slug']) ?>" target="_blank" 
                               class="bg-green-500 text-white px-3 py-2 rounded-md hover:bg-green-600 text-sm">
                                <i class="fas fa-eye"></i> View Project
                            </a>
                            <button onclick="openEditProjectModal(<?= $project['id'] ?>, '<?= addslashes(htmlspecialchars($project['name'])) ?>', '<?= addslashes(htmlspecialchars($project['description'])) ?>', '<?= addslashes(htmlspecialchars($project['tech_stack'])) ?>', '<?= addslashes(htmlspecialchars($project['github_url'])) ?>', '<?= addslashes(htmlspecialchars($project['live_url'])) ?>', '<?= $project['category'] ?>', '<?= addslashes(htmlspecialchars($project['readme_file'] ?? '')) ?>')" 
                                    class="bg-yellow-500 text-white px-3 py-2 rounded-md hover:bg-yellow-600 text-sm">
                                    <i class="fas fa-edit"></i> Edit
                            </button>
                            <form method="POST" onsubmit="return confirm('Delete this project?')">
                                <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                                <input type="hidden" name="action" value="delete_project">
                                <input type="hidden" name="id" value="<?= $project['id'] ?>">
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

<!-- README Management Modal -->
<!-- Edit Project Modal -->
<div id="editProjectModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-10 mx-auto p-5 border w-full max-w-3xl shadow-lg rounded-md bg-white">
        <h3 class="text-lg font-medium mb-4">Edit Project</h3>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
            <input type="hidden" name="action" value="edit_project">
            <input type="hidden" name="id" id="editProjectId">
            
            <div class="grid grid-cols-2 gap-4">
                <div class="col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Project Title *</label>
                    <input type="text" name="title" id="editProjectTitle" required class="w-full border border-gray-300 rounded-md px-3 py-2">
                </div>
                
                <div class="col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Description *</label>
                    <textarea name="description" id="editProjectDescription" rows="4" required class="w-full border border-gray-300 rounded-md px-3 py-2"></textarea>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Tech Stack *</label>
                    <input type="text" name="tech_stack" id="editProjectTech" required placeholder="PHP, React, MySQL" class="w-full border border-gray-300 rounded-md px-3 py-2">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Category</label>
                    <select name="category" id="editProjectCategory" class="w-full border border-gray-300 rounded-md px-3 py-2">
                        <option value="other">Other</option>
                        <option value="frontend">Frontend</option>
                        <option value="backend">Backend</option>
                        <option value="fullstack">Full Stack</option>
                        <option value="ai_ml">AI/ML</option>
                        <option value="mobile">Mobile</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">GitHub URL</label>
                    <input type="url" name="github_url" id="editProjectGithub" class="w-full border border-gray-300 rounded-md px-3 py-2">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Live Demo URL</label>
                    <input type="url" name="live_url" id="editProjectLive" class="w-full border border-gray-300 rounded-md px-3 py-2">
                </div>
                
                <div class="col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Project Image (optional - leave blank to keep current)</label>
                    <input type="file" name="image" class="w-full border border-gray-300 rounded-md px-3 py-2" accept="image/*">
                </div>
                
                <div class="col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">README.md File (optional)</label>
                    <div id="editReadmeFileName" class="hidden mb-2 px-3 py-2 bg-blue-50 border border-blue-200 rounded-md text-sm text-blue-800">
                        <i class="fas fa-file-alt mr-2"></i> Current README: <span id="editReadmeFileDisplay"></span>
                    </div>
                    <input type="file" name="readme_file" id="editReadmeFileInput" accept=".md" class="w-full border border-gray-300 rounded-md px-3 py-2">
                    <p class="text-xs text-gray-500 mt-1">Leave blank to keep current README. Upload a new .md file to replace it.</p>
                </div>
            </div>
            
            <div class="flex justify-end space-x-2 mt-6">
                <button type="button" id="editDeleteReadmeBtn" onclick="deleteReadmeFromEditModal(document.getElementById('editProjectId').value)" class="hidden bg-red-600 text-white px-4 py-2 rounded-md hover:bg-red-700">
                    <i class="fas fa-trash"></i> Delete README
                </button>
                <button type="button" onclick="document.getElementById('editProjectModal').classList.add('hidden')" class="bg-gray-300 text-gray-700 px-4 py-2 rounded-md">Cancel</button>
                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-md">
                    <i class="fas fa-save"></i> Save Changes
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Add Project Modal -->
<div id="addProjectModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-10 mx-auto p-5 border w-full max-w-3xl shadow-lg rounded-md bg-white">
        <h3 class="text-lg font-medium mb-4">Add New Project</h3>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
            <input type="hidden" name="action" value="add_project">
            
            <div class="grid grid-cols-2 gap-4">
                <div class="col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Project Title *</label>
                    <input type="text" name="title" id="project_title" required class="w-full border border-gray-300 rounded-md px-3 py-2">
                </div>
                
                <div class="col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Description *</label>
                    <div class="flex gap-2">
                        <textarea name="description" id="project_description" rows="4" required class="flex-1 border border-gray-300 rounded-md px-3 py-2"></textarea>
                        <button type="button" onclick="generateProjectDescription()" class="text-xs bg-purple-100 text-purple-700 px-3 py-2 rounded hover:bg-purple-200 h-fit whitespace-nowrap">
                            <i class="fas fa-magic"></i> Generate with AI
                        </button>
                    </div>
                    <p class="text-xs text-gray-500 mt-1">AI will generate a summary automatically when you submit</p>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Tech Stack (comma-separated)</label>
                    <input type="text" name="tech_stack" placeholder="React, Node.js, MongoDB" 
                           class="w-full border border-gray-300 rounded-md px-3 py-2">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Category</label>
                    <select name="category" class="w-full border border-gray-300 rounded-md px-3 py-2">
                        <option value="frontend">Frontend</option>
                        <option value="backend">Backend</option>
                        <option value="fullstack">Full Stack</option>
                        <option value="ai_ml">AI/ML</option>
                        <option value="mobile">Mobile</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">GitHub URL</label>
                    <input type="url" name="github_url" class="w-full border border-gray-300 rounded-md px-3 py-2">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Live URL</label>
                    <input type="url" name="live_url" class="w-full border border-gray-300 rounded-md px-3 py-2">
                </div>
                
                <div class="col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Project Thumbnail</label>
                    <input type="file" name="image" accept="image/*" class="w-full border border-gray-300 rounded-md px-3 py-2">
                </div>

                <div class="col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">README.md File</label>
                    <input type="file" name="readme_file" accept=".md" class="w-full border border-gray-300 rounded-md px-3 py-2">
                    <p class="text-xs text-gray-500 mt-1">Optional. Upload a Markdown file for the project's README.</p>
                </div>
            </div>
            
            <div class="flex justify-end pt-4">
                <button type="button" onclick="document.getElementById('addProjectModal').classList.add('hidden')" 
                        class="bg-gray-300 text-gray-700 px-4 py-2 rounded-md">Cancel</button>
                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-md">
                    <i class="fas fa-plus"></i> Add Project
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function generateProjectDescription() {
    const titleInput = document.getElementById('project_title');
    const descInput = document.getElementById('project_description');
    
    if (!titleInput.value) {
        alert('Please enter Project Title first');
        return;
    }
    
    const button = event.target.closest('button');
    button.disabled = true;
    button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating...';
    
    let generatedText = '';
    const url = `/ModernPortFolio/admin/api/generate_stream.php?type=project&data=${encodeURIComponent(titleInput.value)}`;
    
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
                generatedText += data.chunk;
                descInput.value = generatedText;
                descInput.scrollTop = descInput.scrollHeight;
            } else if (data.complete) {
                button.innerHTML = '<i class="fas fa-magic"></i> Generate with AI';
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
        button.innerHTML = '<i class="fas fa-magic"></i> Generate with AI';
        button.disabled = false;
        eventSource.close();
    };
}

function openEditProjectModal(projectId, title, description, tech_stack, github_url, live_url, category, readmeFile) {
    document.getElementById('editProjectId').value = projectId;
    document.getElementById('editProjectTitle').value = title;
    document.getElementById('editProjectDescription').value = description;
    document.getElementById('editProjectTech').value = tech_stack;
    document.getElementById('editProjectGithub').value = github_url;
    document.getElementById('editProjectLive').value = live_url;
    document.getElementById('editProjectCategory').value = category;
    
    // Handle README file display and delete button
    const editReadmeDisplay = document.getElementById('editReadmeFileName');
    const editDeleteReadmeBtn = document.getElementById('editDeleteReadmeBtn');
    const editReadmeFileInput = document.getElementById('editReadmeFileInput');
    const editReadmeFileDisplay = document.getElementById('editReadmeFileDisplay');

    if (readmeFile && readmeFile.length > 0) {
        const fileName = readmeFile.split('/').pop();
        editReadmeFileDisplay.textContent = fileName;
        editReadmeDisplay.classList.remove('hidden');
        editDeleteReadmeBtn.classList.remove('hidden');
    } else {
        editReadmeDisplay.classList.add('hidden');
        editDeleteReadmeBtn.classList.add('hidden');
    }
    editReadmeFileInput.value = ''; // Clear file input

    document.getElementById('editProjectModal').classList.remove('hidden');
}

function deleteReadmeFromEditModal(projectId) {
    if (!confirm('Are you sure you want to delete the README file?')) {
        return;
    }

    // Create a temporary form to submit the delete action
    const form = document.createElement('form');
    form.method = 'POST';
    form.innerHTML = `
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
        <input type="hidden" name="action" value="delete_readme">
        <input type="hidden" name="project_id" value="${projectId}">
    `;
    document.body.appendChild(form);
    form.submit();
}

// Close modals when clicking outside
document.addEventListener('click', function(event) {
    const readmeModal = document.getElementById('readmeModal');
    const editModal = document.getElementById('editProjectModal');
    
    if (readmeModal && event.target === readmeModal) {
        readmeModal.classList.add('hidden');
    }
    if (editModal && event.target === editModal) {
        editModal.classList.add('hidden');
    }
});
</script>

<?php require_once __DIR__ . '/../includes/chatbot_widget.php'; ?>

<?php include 'includes/footer.php'; ?>