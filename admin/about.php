<?php
require_once __DIR__ . '/../config/config.php';
requireLogin();

$database = new Database();
$db = $database->getConnection();

$success = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request';
    } else {
        $name = $_POST['name'];
        $tagline = sanitize($_POST['tagline']);
        $summary = sanitize($_POST['summary']);
        $phone = sanitize($_POST['phone']);
        $email = sanitize($_POST['email']);
        $location = sanitize($_POST['location']);
        $github_url = sanitize($_POST['github_url']);
        $linkedin_url = sanitize($_POST['linkedin_url']);
        $twitter_url = sanitize($_POST['twitter_url']);
        $instagram_url = sanitize($_POST['instagram_url']);
        
        // Handle profile photo upload
        $profile_photo = null;
        if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];
            $filename = $_FILES['profile_photo']['name'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            
            if (in_array($ext, $allowed)) {
                $newFilename = 'profile_' . time() . '.' . $ext;
                $uploadPath = PROFILE_UPLOAD . $newFilename;
                
                if (!is_dir(PROFILE_UPLOAD)) {
                    mkdir(PROFILE_UPLOAD, 0755, true);
                }
                
                if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $uploadPath)) {
                    $profile_photo = $newFilename;
                }
            }
        }
        
        // Handle resume upload
        $resume_file = null;
        if (isset($_FILES['resume_file']) && $_FILES['resume_file']['error'] === 0) {
            $filename = $_FILES['resume_file']['name'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            
            if ($ext === 'pdf') {
                $newFilename = 'resume_' . time() . '.pdf';
                $uploadPath = RESUME_UPLOAD . $newFilename;
                
                if (!is_dir(RESUME_UPLOAD)) {
                    mkdir(RESUME_UPLOAD, 0755, true);
                }
                
                if (move_uploaded_file($_FILES['resume_file']['tmp_name'], $uploadPath)) {
                    $resume_file = $newFilename;
                }
            }
        }
        
        // Check if record exists
        $stmt = $db->query("SELECT id FROM about LIMIT 1");
        $existing = $stmt->fetch();
        
        if ($existing) {
            // Update
            $sql = "UPDATE about SET name = ?, tagline = ?, summary = ?, phone = ?, email = ?, location = ?, 
                    github_url = ?, linkedin_url = ?, twitter_url = ?, instagram_url = ?";
            $params = [$name, $tagline, $summary, $phone, $email, $location, $github_url, $linkedin_url, $twitter_url, $instagram_url];
            
            if ($profile_photo) {
                $sql .= ", profile_photo = ?";
                $params[] = $profile_photo;
            }
            if ($resume_file) {
                $sql .= ", resume_file = ?";
                $params[] = $resume_file;
            }
            
            $sql .= " WHERE id = ?";
            $params[] = $existing['id'];
            
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
        } else {
            // Insert
            $stmt = $db->prepare("INSERT INTO about (name, tagline, summary, phone, email, location, github_url, linkedin_url, twitter_url, instagram_url, profile_photo, resume_file) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name, $tagline, $summary, $phone, $email, $location, $github_url, $linkedin_url, $twitter_url, $instagram_url, $profile_photo, $resume_file]);
        }
        
        $success = 'About information updated successfully';
    }
}

// Get current data
$stmt = $db->query("SELECT * FROM about LIMIT 1");
$about = $stmt->fetch();

$pageTitle = 'About Manager';
include 'includes/header.php';
?>

<div class="py-6">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 md:px-8">
        <h1 class="text-2xl font-semibold text-gray-900">About Manager</h1>
    </div>
    
    <div class="max-w-7xl mx-auto px-4 sm:px-6 md:px-8">
        <?php if ($success): ?>
            <div class="mt-4 rounded-md bg-green-50 p-4">
                <p class="text-sm text-green-800"><?= html_entity_decode($success) ?></p>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="mt-4 rounded-md bg-red-50 p-4">
                <p class="text-sm text-red-800"><?= html_entity_decode($error) ?></p>
            </div>
        <?php endif; ?>
        
        <div class="mt-6 bg-white shadow rounded-lg">
            <form method="POST" enctype="multipart/form-data" class="px-6 py-4 space-y-6">
                <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                
                <!-- Profile Photo -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Profile Photo</label>
                    <?php if ($about && $about['profile_photo']): ?>
                        <img src="<?= BASE_URL ?>uploads/profile/<?= html_entity_decode($about['profile_photo']) ?>" 
                             alt="Profile" class="w-32 h-32 rounded-full object-cover mb-2">
                    <?php endif; ?>
                    <input type="file" name="profile_photo" accept="image/*" 
                           class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                </div>
                
                <!-- Basic Info -->
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
<input type="text" 
       name="name" 
       required
       value="<?php 
            echo htmlspecialchars($about['name'] ?? '', ENT_QUOTES, 'UTF-8'); 
       ?>"
       placeholder="e.g., Ganesh"
       class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500">


                               
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Tagline</label>
                        <input type="text" name="tagline" value="<?= html_entity_decode($about['tagline'] ?? '') ?>" 
                               placeholder="e.g., Full Stack Developer"
                               class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Email</label>
                        <input type="email" name="email" value="<?= html_entity_decode($about['email'] ?? '') ?>" 
                               class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Phone</label>
                        <input type="text" name="phone" value="<?= html_entity_decode($about['phone'] ?? '') ?>" 
                               class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium text-gray-700">Location</label>
                        <input type="text" name="location" value="<?= html_entity_decode($about['location'] ?? '') ?>" 
                               placeholder="e.g., Mumbai, India"
                               class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                </div>
                
                <!-- Summary -->
                <div>
                    <label class="block text-sm font-medium text-gray-700">About Summary</label>
                    <textarea name="summary" rows="5" 
                              class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500"><?= html_entity_decode($about['summary'] ?? '') ?></textarea>
                </div>
                
                <!-- Resume -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Resume (PDF)</label>
                    <?php if ($about && $about['resume_file']): ?>
                        <p class="text-sm text-gray-600 mb-2">
                            Current: <a href="<?= BASE_URL ?>uploads/resume/<?= $about['resume_file'] ?>" 
                                       target="_blank" class="text-blue-600 hover:underline">View Resume</a>
                        </p>
                    <?php endif; ?>
                    <input type="file" name="resume_file" accept=".pdf" 
                           class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                </div>
                
                <!-- Social Links -->
                <div class="border-t pt-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Social Media Links</h3>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">
                                <i class="fab fa-github"></i> GitHub URL
                            </label>
                            <input type="url" name="github_url" value="<?= html_entity_decode($about['github_url'] ?? '') ?>" 
                                   class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700">
                                <i class="fab fa-linkedin"></i> LinkedIn URL
                            </label>
                            <input type="url" name="linkedin_url" value="<?= html_entity_decode($about['linkedin_url'] ?? '') ?>" 
                                   class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700">
                                <i class="fab fa-twitter"></i> Twitter URL
                            </label>
                            <input type="url" name="twitter_url" value="<?= html_entity_decode($about['twitter_url'] ?? '') ?>" 
                                   class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700">
                                <i class="fab fa-instagram"></i> Instagram URL
                            </label>
                            <input type="url" name="instagram_url" value="<?= html_entity_decode($about['instagram_url'] ?? '') ?>" 
                                   class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        </div>
                    </div>
                </div>
                
                <!-- Submit -->
                <div class="flex justify-end space-x-3 pt-6 border-t">
                    <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-md hover:bg-blue-700">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/chatbot_widget.php'; ?>

<?php include 'includes/footer.php'; ?>
