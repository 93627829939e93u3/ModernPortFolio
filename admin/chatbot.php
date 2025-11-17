<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/Chatbot.php';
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
        $chatbot = new Chatbot();
        
        // Update chatbot settings
        try {
            $settings = [
                'chatbot_enabled' => isset($_POST['chatbot_enabled']) ? '1' : '0',
                'chatbot_name' => sanitize($_POST['chatbot_name']),
                'chatbot_title' => sanitize($_POST['chatbot_title']),
                'system_prompt' => $_POST['system_prompt'],
                'allow_read_services' => isset($_POST['allow_read_services']) ? '1' : '0',
                'allow_read_projects' => isset($_POST['allow_read_projects']) ? '1' : '0',
                'allow_read_skills' => isset($_POST['allow_read_skills']) ? '1' : '0',
                'allow_read_certificates' => isset($_POST['allow_read_certificates']) ? '1' : '0',
                'allow_read_users' => isset($_POST['allow_read_users']) ? '1' : '0',
                'max_history' => sanitize($_POST['max_history'])
            ];
            
            foreach ($settings as $key => $value) {
                $chatbot->updateSetting($key, $value);
            }
            
            $success = 'Chatbot settings updated successfully!';
        } catch (Exception $e) {
            $error = 'Error updating settings: ' . $e->getMessage();
        }
    }
}

// Get current chatbot settings
$chatbot = new Chatbot();
$settings = $chatbot->getAllSettings();

$pageTitle = 'Chatbot Settings';
include 'includes/header.php';
?>

<div class="py-6">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 md:px-8">
        <h1 class="text-2xl font-semibold text-gray-900">Chatbot Configuration</h1>
    </div>
    
    <div class="max-w-7xl mx-auto px-4 sm:px-6 md:px-8">
        <?php if ($success): ?>
            <div class="mt-4 rounded-md bg-green-50 p-4">
                <div class="flex">
                    <i class="fas fa-check-circle text-green-400"></i>
                    <div class="ml-3">
                        <p class="text-sm text-green-800"><?= htmlspecialchars($success) ?></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="mt-4 rounded-md bg-red-50 p-4">
                <div class="flex">
                    <i class="fas fa-exclamation-circle text-red-400"></i>
                    <div class="ml-3">
                        <p class="text-sm text-red-800"><?= htmlspecialchars($error) ?></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        
        <div class="mt-6 space-y-6">
            <!-- Chatbot Status -->
            <div class="bg-white shadow rounded-lg">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">
                        <i class="fas fa-comments text-blue-600"></i> Chatbot Status
                    </h3>
                </div>
                <div class="px-6 py-4">
                    <?php if ($chatbot->isEnabled()): ?>
                        <div class="rounded-md bg-green-50 p-4">
                            <div class="flex">
                                <i class="fas fa-check-circle text-green-400 text-2xl"></i>
                                <div class="ml-3">
                                    <h3 class="text-sm font-medium text-green-800">Chatbot is Active</h3>
                                    <p class="text-sm text-green-700 mt-1">
                                        Name: <strong><?= htmlspecialchars($chatbot->getName()) ?></strong> | 
                                        Title: <strong><?= htmlspecialchars($chatbot->getTitle()) ?></strong>
                                    </p>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="rounded-md bg-yellow-50 p-4">
                            <div class="flex">
                                <i class="fas fa-exclamation-circle text-yellow-400 text-2xl"></i>
                                <div class="ml-3">
                                    <h3 class="text-sm font-medium text-yellow-800">Chatbot is Disabled</h3>
                                    <p class="text-sm text-yellow-700 mt-1">Enable the chatbot below to activate it on all pages.</p>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Chatbot Settings Form -->
            <form method="POST" class="bg-white shadow rounded-lg">
                <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">
                        <i class="fas fa-cog text-purple-600"></i> General Settings
                    </h3>
                </div>
                
                <div class="px-6 py-4 space-y-6">
                    <!-- Enable Chatbot -->
                    <div class="flex items-center">
                        <input type="checkbox" name="chatbot_enabled" id="chatbot_enabled" 
                               <?= ($settings['chatbot_enabled'] ?? '0') === '1' ? 'checked' : '' ?>
                               class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                        <label for="chatbot_enabled" class="ml-2 block text-sm text-gray-900">
                            <strong>Enable Chatbot</strong>
                            <p class="text-gray-500">Make the chatbot available on all public pages</p>
                        </label>
                    </div>
                    
                    <!-- Chatbot Name -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Chatbot Assistant Name</label>
                        <input type="text" name="chatbot_name" value="<?= htmlspecialchars($settings['chatbot_name'] ?? '') ?>" 
                               placeholder="e.g., Mr. Ganesh"
                               class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-purple-500 focus:border-purple-500">
                        <p class="text-gray-500 text-sm mt-1">The name displayed in the chatbot header</p>
                    </div>
                    
                    <!-- Chatbot Title -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Chatbot Title</label>
                        <input type="text" name="chatbot_title" value="<?= htmlspecialchars($settings['chatbot_title'] ?? '') ?>" 
                               placeholder="e.g., Support Assistant"
                               class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-purple-500 focus:border-purple-500">
                        <p class="text-gray-500 text-sm mt-1">The title/status displayed in the chatbot header</p>
                    </div>
                    
                    <!-- System Prompt -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700">System Prompt</label>
                        <textarea name="system_prompt" rows="5" 
                                  class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-purple-500 focus:border-purple-500"><?= htmlspecialchars($settings['system_prompt'] ?? '') ?></textarea>
                        <p class="text-gray-500 text-sm mt-1">Define how the chatbot behaves. Example: "You are a helpful support assistant named Mr. Ganesh. You are professional and friendly..."</p>
                    </div>
                </div>
                
                <!-- Database Access Settings -->
                <div class="px-6 py-4 border-t border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">
                        <i class="fas fa-database text-green-600"></i> Database Access Permissions
                    </h3>
                    <p class="text-gray-600 text-sm mb-4">
                        Select which database tables the chatbot can read to provide information to users:
                    </p>
                    
                    <div class="space-y-3">
                        <div class="flex items-center">
                            <input type="checkbox" name="allow_read_services" id="allow_services" 
                                   <?= ($settings['allow_read_services'] ?? '0') === '1' ? 'checked' : '' ?>
                                   class="h-4 w-4 text-green-600 focus:ring-green-500 border-gray-300 rounded">
                            <label for="allow_services" class="ml-2 block text-sm text-gray-900">
                                <strong>Services</strong> - Allow reading service descriptions and details
                            </label>
                        </div>
                        
                        <div class="flex items-center">
                            <input type="checkbox" name="allow_read_projects" id="allow_projects" 
                                   <?= ($settings['allow_read_projects'] ?? '0') === '1' ? 'checked' : '' ?>
                                   class="h-4 w-4 text-green-600 focus:ring-green-500 border-gray-300 rounded">
                            <label for="allow_projects" class="ml-2 block text-sm text-gray-900">
                                <strong>Projects</strong> - Allow reading project information and portfolios
                            </label>
                        </div>
                        
                        <div class="flex items-center">
                            <input type="checkbox" name="allow_read_skills" id="allow_skills" 
                                   <?= ($settings['allow_read_skills'] ?? '0') === '1' ? 'checked' : '' ?>
                                   class="h-4 w-4 text-green-600 focus:ring-green-500 border-gray-300 rounded">
                            <label for="allow_skills" class="ml-2 block text-sm text-gray-900">
                                <strong>Skills</strong> - Allow reading expertise and technical skills
                            </label>
                        </div>
                        
                        <div class="flex items-center">
                            <input type="checkbox" name="allow_read_certificates" id="allow_certificates" 
                                   <?= ($settings['allow_read_certificates'] ?? '0') === '1' ? 'checked' : '' ?>
                                   class="h-4 w-4 text-green-600 focus:ring-green-500 border-gray-300 rounded">
                            <label for="allow_certificates" class="ml-2 block text-sm text-gray-900">
                                <strong>Certificates</strong> - Allow reading certifications and credentials
                            </label>
                        </div>
                        
                        <div class="flex items-center">
                            <input type="checkbox" name="allow_read_users" id="allow_users" 
                                   <?= ($settings['allow_read_users'] ?? '0') === '1' ? 'checked' : '' ?>
                                   class="h-4 w-4 text-red-600 focus:ring-red-500 border-gray-300 rounded">
                            <label for="allow_users" class="ml-2 block text-sm text-gray-900">
                                <strong class="text-red-600">Users</strong> - Allow reading user information (⚠️ Not recommended)
                            </label>
                        </div>
                    </div>
                </div>
                
                <!-- Additional Settings -->
                <div class="px-6 py-4 border-t border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">
                        <i class="fas fa-sliders-h text-blue-600"></i> Additional Settings
                    </h3>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Max Conversation History</label>
                        <input type="number" name="max_history" value="<?= htmlspecialchars($settings['max_history'] ?? '50') ?>" 
                               min="10" max="500"
                               class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        <p class="text-gray-500 text-sm mt-1">Maximum number of messages to keep in conversation history</p>
                    </div>
                </div>
                
                <!-- Save Button -->
                <div class="px-6 py-4 border-t border-gray-200 flex gap-3">
                    <button type="submit" class="bg-purple-600 text-white px-6 py-2 rounded-md hover:bg-purple-700 transition">
                        <i class="fas fa-save"></i> Save Chatbot Settings
                    </button>
                    <a href="<?= ADMIN_URL ?>index.php" class="bg-gray-300 text-gray-800 px-6 py-2 rounded-md hover:bg-gray-400 transition">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                </div>
            </form>
            
            <!-- Test Chatbot -->
            <div class="bg-white shadow rounded-lg">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">
                        <i class="fas fa-flask text-orange-600"></i> Test Chatbot
                    </h3>
                </div>
                <div class="px-6 py-4">
                    <p class="text-gray-600 mb-4">Test your chatbot settings by sending a message:</p>
                    <div class="flex gap-2">
                        <input type="text" id="test-message" placeholder="Type a test message..." 
                               class="flex-1 border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-orange-500 focus:border-orange-500">
                        <button type="button" id="test-btn" class="bg-orange-600 text-white px-4 py-2 rounded-md hover:bg-orange-700">
                            <i class="fas fa-send"></i> Test
                        </button>
                    </div>
                    <div id="test-result" class="mt-4 p-4 bg-gray-50 rounded-md border border-gray-200" style="display: none;">
                        <p id="test-response" class="text-gray-800"></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('test-btn').addEventListener('click', function() {
    const message = document.getElementById('test-message').value.trim();
    if (!message) {
        alert('Please enter a message');
        return;
    }
    
    const resultDiv = document.getElementById('test-result');
    const responseDiv = document.getElementById('test-response');
    const btn = document.getElementById('test-btn');
    
    btn.disabled = true;
    btn.textContent = 'Testing...';
    resultDiv.style.display = 'block';
    responseDiv.textContent = 'Waiting for response...';
    
    fetch('/api/chatbot.php?message=' + encodeURIComponent(message))
        .then(response => response.body.getReader())
        .then(reader => {
            const decoder = new TextDecoder();
            let fullResponse = '';
            
            function read() {
                reader.read().then(({ done, value }) => {
                    if (done) {
                        btn.disabled = false;
                        btn.innerHTML = '<i class="fas fa-send"></i> Test';
                        return;
                    }
                    
                    const text = decoder.decode(value, { stream: true });
                    const lines = text.split('\n');
                    
                    lines.forEach(line => {
                        if (line.startsWith('data: ')) {
                            try {
                                const data = JSON.parse(line.slice(6));
                                if (data.char) {
                                    fullResponse += data.char;
                                    responseDiv.textContent = fullResponse;
                                }
                            } catch(e) {}
                        }
                    });
                    
                    read();
                });
            }
            
            read();
        })
        .catch(error => {
            responseDiv.textContent = 'Error: ' + error.message;
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-send"></i> Test';
        });
});

// Allow Enter key to test
document.getElementById('test-message').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        document.getElementById('test-btn').click();
    }
});
</script>

<?php require_once __DIR__ . '/../includes/chatbot_widget.php'; ?>
<?php include 'includes/footer.php'; ?>
