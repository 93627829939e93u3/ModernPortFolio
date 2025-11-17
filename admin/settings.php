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
        $action = $_POST['action'] ?? '';
        
        if ($action === 'update_settings') {
            // Only update settings that were submitted in the form
            $settings_to_update = [];
            
            // Check which settings were submitted and only update those
            if (isset($_POST['smtp_host'])) {
                $settings_to_update['smtp_host'] = sanitize($_POST['smtp_host']);
                $settings_to_update['smtp_port'] = sanitize($_POST['smtp_port']);
                $settings_to_update['smtp_username'] = sanitize($_POST['smtp_username']);
                $settings_to_update['smtp_password'] = $_POST['smtp_password'];
                $settings_to_update['smtp_from_email'] = sanitize($_POST['smtp_from_email']);
                $settings_to_update['smtp_from_name'] = sanitize($_POST['smtp_from_name']);
            }
            
            if (isset($_POST['github_username'])) {
                $settings_to_update['github_token'] = $_POST['github_token'];
                $settings_to_update['github_username'] = sanitize($_POST['github_username']);
            }
            
            if (isset($_POST['ai_platform'])) {
                $platform = sanitize($_POST['ai_platform']);
                $apiKey = $_POST['ai_api_key'] ?? '';
                
                // Generate API URL based on platform and API key
                $apiUrl = '';
                switch ($platform) {
                    case 'gemini':
                        $apiUrl = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key=' . $apiKey;
                        break;
                    case 'openai':
                        $apiUrl = 'https://api.openai.com/v1/chat/completions';
                        break;
                    case 'claude':
                        $apiUrl = 'https://api.anthropic.com/v1/messages';
                        break;
                }
                
                $settings_to_update['ai_api_key'] = $apiKey;
                $settings_to_update['ai_api_url'] = $apiUrl;
                $settings_to_update['ai_platform'] = $platform;
            }
            
            if (isset($_POST['maintenance_mode']) || array_key_exists('maintenance_mode', $_POST)) {
                $settings_to_update['maintenance_mode'] = isset($_POST['maintenance_mode']) ? '1' : '0';
            }
            
            // Update only the submitted settings
            foreach ($settings_to_update as $key => $value) {
                $stmt = $db->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = ?");
                $stmt->execute([$value, $key]);
            }
            
            $success = 'Settings updated successfully';
        }
        
        if ($action === 'change_password') {
            require_once __DIR__ . '/../includes/Auth.php';
            $auth = new Auth();
            
            $result = $auth->changePassword(
                $_SESSION['admin_id'],
                $_POST['current_password'],
                $_POST['new_password']
            );
            
            if ($result['success']) {
                $success = $result['message'];
            } else {
                $error = $result['message'];
            }
        }
        
        if ($action === 'change_email') {
            $new_email = sanitize($_POST['new_email']);
            $current_password = $_POST['current_password'];
            
            // Verify current password
            $stmt = $db->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['admin_id']]);
            $user_data = $stmt->fetch();
            
            if (!password_verify($current_password, $user_data['password'])) {
                $error = 'Current password is incorrect';
            } else {
                // Check if new email already exists
                $stmt = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
                $stmt->execute([$new_email, $_SESSION['admin_id']]);
                if ($stmt->fetch()) {
                    $error = 'This email is already in use';
                } else {
                    // Update email
                    $stmt = $db->prepare("UPDATE users SET email = ? WHERE id = ?");
                    $stmt->execute([$new_email, $_SESSION['admin_id']]);
                    $success = 'Email updated successfully';
                }
            }
        }
        
        if ($action === 'enable_2fa') {
            require_once __DIR__ . '/../includes/Auth.php';
            $auth = new Auth();
            
            $totpData = $auth->generateTOTP($_SESSION['admin_id']);
            $_SESSION['totp_setup'] = $totpData;
        }
        
        if ($action === 'verify_2fa') {
            require_once __DIR__ . '/../includes/Auth.php';
            $auth = new Auth();
            
            $code = sanitize($_POST['totp_code']);
            if ($auth->enableTOTP($_SESSION['admin_id'], $code)) {
                unset($_SESSION['totp_setup']);
                $success = '2FA enabled successfully';
            } else {
                $error = 'Invalid code. Please try again.';
            }
        }
        
        if ($action === 'disable_2fa') {
            require_once __DIR__ . '/../includes/Auth.php';
            $auth = new Auth();
            $auth->disableTOTP($_SESSION['admin_id']);
            $success = '2FA disabled successfully';
        }
    }
}

// Get current settings
$stmt = $db->query("SELECT setting_key, setting_value FROM settings");
$settingsData = $stmt->fetchAll();
$settings = [];
foreach ($settingsData as $row) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

// Get user info
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['admin_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Default user if not found
if (!$user || !is_array($user)) {
    $user = [
        'name' => 'Admin',
        'email' => 'admin@portfolio.com',
        'totp_enabled' => 0
    ];
}

// Function to test AI API connectivity and get status
function testAIAPI($apiUrl, $apiKey, $platform) {
    $status = [
        'active' => false,
        'message' => '',
        'expiry' => '',
        'error' => ''
    ];
    
    if (empty($apiUrl) || empty($apiKey)) {
        $status['message'] = 'API key or URL not configured';
        return $status;
    }
    
    try {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $apiUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
        
        if ($platform === 'gemini') {
            // Gemini API test
            $requestBody = json_encode([
                'contents' => [
                    [
                        'parts' => [
                            ['text' => 'Hello, this is a test.']
                        ]
                    ]
                ]
            ]);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        } elseif ($platform === 'openai') {
            // OpenAI API test
            $requestBody = json_encode([
                'model' => 'gpt-3.5-turbo',
                'messages' => [
                    ['role' => 'user', 'content' => 'Hello']
                ],
                'max_tokens' => 10
            ]);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Bearer ' . $apiKey,
                'Content-Type: application/json'
            ]);
        } elseif ($platform === 'claude') {
            // Claude API test
            $requestBody = json_encode([
                'model' => 'claude-3-haiku-20240307',
                'max_tokens' => 10,
                'messages' => [
                    ['role' => 'user', 'content' => 'Hello']
                ]
            ]);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'x-api-key: ' . $apiKey,
                'Content-Type: application/json',
                'anthropic-version: 2023-06-01'
            ]);
        }
        
        curl_setopt($ch, CURLOPT_POSTFIELDS, $requestBody);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            $status['message'] = 'Connection error';
            $status['error'] = $error;
            return $status;
        }
        
        if ($httpCode === 200 || $httpCode === 201) {
            $status['active'] = true;
            $status['message'] = 'API is working correctly';
        } elseif ($httpCode === 401 || $httpCode === 403) {
            $status['active'] = false;
            $status['message'] = 'Invalid or expired API key';
            $status['error'] = 'Authentication failed (HTTP ' . $httpCode . ')';
        } elseif ($httpCode === 429) {
            $status['active'] = true; // API is working, just rate limited
            $status['message'] = 'API is active but rate limited';
        } else {
            $status['active'] = false;
            $status['message'] = 'API test failed';
            $status['error'] = 'HTTP ' . $httpCode;
        }
        
    } catch (Exception $e) {
        $status['message'] = 'Test error';
        $status['error'] = $e->getMessage();
    }
    
    return $status;
}

// Test API if configured
$aiStatus = testAIAPI(
    $settings['ai_api_url'] ?? '',
    $settings['ai_api_key'] ?? '',
    $settings['ai_platform'] ?? 'gemini'
);

$pageTitle = 'Settings';
include 'includes/header.php';
?>

<div class="py-6">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 md:px-8">
        <h1 class="text-2xl font-semibold text-gray-900">Settings</h1>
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
            <!-- SMTP Settings -->
            <div class="bg-white shadow rounded-lg">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">
                        <i class="fas fa-envelope text-blue-600"></i> Email (SMTP) Settings
                    </h3>
                </div>
                <form method="POST" class="px-6 py-4 space-y-4">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    <input type="hidden" name="action" value="update_settings">
                    
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">SMTP Host</label>
                            <input type="text" name="smtp_host" value="<?= htmlspecialchars($settings['smtp_host'] ?? '') ?>" 
                                   class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700">SMTP Port</label>
                            <input type="text" name="smtp_port" value="<?= htmlspecialchars($settings['smtp_port'] ?? '') ?>" 
                                   class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700">SMTP Username</label>
                            <input type="text" name="smtp_username" value="<?= htmlspecialchars($settings['smtp_username'] ?? '') ?>" 
                                   class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700">SMTP Password</label>
                            <input type="password" name="smtp_password" value="<?= htmlspecialchars($settings['smtp_password'] ?? '') ?>" 
                                   class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700">From Email</label>
                            <input type="email" name="smtp_from_email" value="<?= htmlspecialchars($settings['smtp_from_email'] ?? '') ?>" 
                                   class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700">From Name</label>
                            <input type="text" name="smtp_from_name" value="<?= htmlspecialchars($settings['smtp_from_name'] ?? '') ?>" 
                                   class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        </div>
                    </div>
                    
                    <div class="pt-4">
                        <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700">
                            <i class="fas fa-save"></i> Save SMTP Settings
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- GitHub Settings -->
            <div class="bg-white shadow rounded-lg">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">
                        <i class="fab fa-github text-gray-800"></i> GitHub Integration
                    </h3>
                </div>
                <form method="POST" class="px-6 py-4 space-y-4">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    <input type="hidden" name="action" value="update_settings">
                    
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">GitHub Username</label>
                            <input type="text" name="github_username" value="<?= htmlspecialchars($settings['github_username'] ?? '') ?>" 
                                   class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700">GitHub Personal Access Token</label>
                            <input type="password" name="github_token" value="<?= htmlspecialchars($settings['github_token'] ?? '') ?>" 
                                   class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        </div>
                    </div>
                    
                    <div class="pt-4">
                        <button type="submit" class="bg-gray-800 text-white px-4 py-2 rounded-md hover:bg-gray-900">
                            <i class="fas fa-save"></i> Save GitHub Settings
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- AI Settings -->
            <div class="bg-white shadow rounded-lg">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">
                        <i class="fas fa-robot text-purple-600"></i> AI Integration
                    </h3>
                </div>
                
                <!-- AI Status Display -->
                <div class="px-6 py-4 border-b border-gray-100">
                    <?php if ($aiStatus['active']): ?>
                        <div class="rounded-md bg-green-50 p-4">
                            <div class="flex">
                                <i class="fas fa-check-circle text-green-400 mt-0.5"></i>
                                <div class="ml-3">
                                    <h3 class="text-sm font-medium text-green-800">API Status: <span class="font-bold">ACTIVE</span></h3>
                                    <div class="mt-2 text-sm text-green-700">
                                        <p><i class="fas fa-check"></i> <?= htmlspecialchars($aiStatus['message']) ?></p>
                                        <p class="mt-1"><i class="fas fa-microchip"></i> Platform: <strong><?= htmlspecialchars(ucfirst($settings['ai_platform'] ?? 'Not configured')) ?></strong></p>
                                        <p class="mt-1"><i class="fas fa-clock"></i> Last Checked: <strong><?= date('Y-m-d H:i:s') ?></strong></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="rounded-md bg-red-50 p-4">
                            <div class="flex">
                                <i class="fas fa-exclamation-circle text-red-400 mt-0.5"></i>
                                <div class="ml-3">
                                    <h3 class="text-sm font-medium text-red-800">API Status: <span class="font-bold">INACTIVE</span></h3>
                                    <div class="mt-2 text-sm text-red-700">
                                        <p><i class="fas fa-times"></i> <?= htmlspecialchars($aiStatus['message']) ?></p>
                                        <?php if (!empty($aiStatus['error'])): ?>
                                            <p class="mt-1"><i class="fas fa-info-circle"></i> Error: <strong><?= htmlspecialchars($aiStatus['error']) ?></strong></p>
                                        <?php endif; ?>
                                        <p class="mt-1"><i class="fas fa-clock"></i> Last Checked: <strong><?= date('Y-m-d H:i:s') ?></strong></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                
                <form method="POST" class="px-6 py-4 space-y-4">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    <input type="hidden" name="action" value="update_settings">
                    
                    <div class="bg-blue-50 border border-blue-200 rounded-md p-4 mb-4">
                        <p class="text-sm text-blue-700">
                            <i class="fas fa-info-circle"></i> Select your AI platform and enter your API key. The API URL will be generated automatically. Click "Save" to test the connection.
                        </p>
                    </div>
                    
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">AI Platform</label>
                            <select name="ai_platform" id="ai_platform" 
                                    class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-purple-500 focus:border-purple-500">
                                <option value="">-- Select Platform --</option>
                                <option value="gemini" <?= ($settings['ai_platform'] ?? '') === 'gemini' ? 'selected' : '' ?>>
                                    Google Gemini
                                </option>
                                <option value="openai" <?= ($settings['ai_platform'] ?? '') === 'openai' ? 'selected' : '' ?>>
                                    OpenAI (GPT-3.5 / GPT-4)
                                </option>
                                <option value="claude" <?= ($settings['ai_platform'] ?? '') === 'claude' ? 'selected' : '' ?>>
                                    Anthropic Claude
                                </option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700">API Key</label>
                            <input type="password" name="ai_api_key" value="<?= htmlspecialchars($settings['ai_api_key'] ?? '') ?>" 
                                   placeholder="Enter your API key here"
                                   class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-purple-500 focus:border-purple-500">
                        </div>
                    </div>
                    
                    <!-- Platform Information -->
                    <div id="platform-info" class="mt-4 p-4 bg-gray-50 rounded-md border border-gray-200">
                        <p class="text-sm text-gray-600">Select a platform to see setup instructions.</p>
                    </div>
                    
                    <div class="pt-4 flex gap-2">
                        <button type="submit" class="bg-purple-600 text-white px-4 py-2 rounded-md hover:bg-purple-700">
                            <i class="fas fa-save"></i> Save AI Settings
                        </button>
                        <button type="button" id="test-api-btn" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700" style="display: none;">
                            <i class="fas fa-flask"></i> Test Connection
                        </button>
                    </div>
                </form>
            </div>
            
            <script>
            document.getElementById('ai_platform').addEventListener('change', function() {
                const platform = this.value;
                const infoDiv = document.getElementById('platform-info');
                const info = {
                    'gemini': {
                        'title': 'Google Gemini API',
                        'url': 'https://aistudio.google.com/apikey',
                        'instructions': [
                            'Visit Google AI Studio: https://aistudio.google.com/apikey',
                            'Click "Get API Key" button',
                            'Copy your API key and paste it above',
                            'Model: Gemini 2.0 Flash'
                        ]
                    },
                    'openai': {
                        'title': 'OpenAI API',
                        'url': 'https://platform.openai.com/api-keys',
                        'instructions': [
                            'Visit OpenAI Platform: https://platform.openai.com/api-keys',
                            'Click "Create new secret key"',
                            'Copy your API key and paste it above',
                            'Models: GPT-3.5 Turbo, GPT-4, GPT-4 Turbo'
                        ]
                    },
                    'claude': {
                        'title': 'Anthropic Claude API',
                        'url': 'https://console.anthropic.com/account/keys',
                        'instructions': [
                            'Visit Anthropic Console: https://console.anthropic.com/account/keys',
                            'Click "Create Key"',
                            'Copy your API key and paste it above',
                            'Models: Claude 3 Opus, Sonnet, Haiku'
                        ]
                    }
                };
                
                if (info[platform]) {
                    const data = info[platform];
                    let html = `
                        <h4 class="font-medium text-gray-900 mb-2">
                            <a href="${data.url}" target="_blank" class="text-purple-600 hover:text-purple-700">
                                ${data.title} <i class="fas fa-external-link-alt"></i>
                            </a>
                        </h4>
                        <ol class="list-decimal list-inside text-sm text-gray-700 space-y-1">
                    `;
                    data.instructions.forEach(instruction => {
                        html += `<li>${instruction}</li>`;
                    });
                    html += `</ol>`;
                    infoDiv.innerHTML = html;
                } else {
                    infoDiv.innerHTML = '<p class="text-sm text-gray-600">Select a platform to see setup instructions.</p>';
                }
            });
            
            // Trigger on page load if platform is already selected
            document.getElementById('ai_platform').dispatchEvent(new Event('change'));
            </script>
            
            <!-- Account Settings -->
            <div class="bg-white shadow rounded-lg">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">
                        <i class="fas fa-user text-blue-600"></i> Account Settings
                    </h3>
                </div>
                <div class="px-6 py-4 space-y-6">
                    <!-- Admin Information -->
                    <div>
                        <h4 class="text-md font-medium text-gray-900 mb-3">Admin Information</h4>
                        <div class="bg-gray-50 p-4 rounded-md mb-4">
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <p class="text-sm font-medium text-gray-700">Name</p>
                                    <p class="text-lg text-gray-900"><?= htmlspecialchars($user['name']) ?></p>
                                </div>
                                <div>
                                    <p class="text-sm font-medium text-gray-700">Current Email</p>
                                    <p class="text-lg text-gray-900"><?= htmlspecialchars($user['email']) ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Change Email -->
                    <div class="border-t pt-6">
                        <h4 class="text-md font-medium text-gray-900 mb-3">Change Email Address</h4>
                        <form method="POST" class="space-y-3">
                            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                            <input type="hidden" name="action" value="change_email">
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700">New Email Address</label>
                                <input type="email" name="new_email" required 
                                       placeholder="Enter your new email" 
                                       class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Confirm with Current Password</label>
                                <input type="password" name="current_password" required 
                                       placeholder="Enter your current password to confirm" 
                                       class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                            </div>
                            
                            <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700">
                                <i class="fas fa-envelope"></i> Update Email
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Security Settings -->
            <div class="bg-white shadow rounded-lg">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">
                        <i class="fas fa-shield-alt text-green-600"></i> Security Settings
                    </h3>
                </div>
                <div class="px-6 py-4 space-y-6">
                    <!-- Change Password -->
                    <div>
                        <h4 class="text-md font-medium text-gray-900 mb-3">Change Password</h4>
                        <form method="POST" class="space-y-3">
                            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                            <input type="hidden" name="action" value="change_password">
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Current Password</label>
                                <input type="password" name="current_password" required 
                                       class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700">New Password</label>
                                <input type="password" name="new_password" required 
                                       class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                            </div>
                            
                            <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded-md hover:bg-green-700">
                                <i class="fas fa-key"></i> Change Password
                            </button>
                        </form>
                    </div>
                    
                    <!-- 2FA Settings -->
                    <div class="border-t pt-6">
                        <h4 class="text-md font-medium text-gray-900 mb-3">Two-Factor Authentication (2FA)</h4>
                        
                        <?php if ($user['totp_enabled']): ?>
                            <p class="text-sm text-green-600 mb-3">
                                <i class="fas fa-check-circle"></i> 2FA is currently enabled
                            </p>
                            <form method="POST">
                                <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                                <input type="hidden" name="action" value="disable_2fa">
                                <button type="submit" class="bg-red-600 text-white px-4 py-2 rounded-md hover:bg-red-700">
                                    <i class="fas fa-times"></i> Disable 2FA
                                </button>
                            </form>
                        <?php elseif (isset($_SESSION['totp_setup'])): ?>
                            <div class="bg-blue-50 p-4 rounded-md mb-4">
                                <p class="text-sm text-gray-700 mb-3">Scan this QR code with Google Authenticator or similar app:</p>
                                <img src="<?= $_SESSION['totp_setup']['qr_code'] ?>" alt="QR Code" class="mb-3">
                                <p class="text-xs text-gray-600">Or enter this secret manually: <code class="bg-white px-2 py-1 rounded"><?= $_SESSION['totp_setup']['secret'] ?></code></p>
                            </div>
                            <form method="POST" class="space-y-3">
                                <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                                <input type="hidden" name="action" value="verify_2fa">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Enter 6-digit code to verify</label>
                                    <input type="text" name="totp_code" required maxlength="6" 
                                           class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                                </div>
                                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700">
                                    <i class="fas fa-check"></i> Verify and Enable
                                </button>
                            </form>
                        <?php else: ?>
                            <p class="text-sm text-gray-600 mb-3">
                                <i class="fas fa-info-circle"></i> 2FA is currently disabled
                            </p>
                            <form method="POST">
                                <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                                <input type="hidden" name="action" value="enable_2fa">
                                <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded-md hover:bg-green-700">
                                    <i class="fas fa-shield-alt"></i> Enable 2FA
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- System Settings -->
            <div class="bg-white shadow rounded-lg">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">
                        <i class="fas fa-cog text-gray-600"></i> System Settings
                    </h3>
                </div>
                <form method="POST" class="px-6 py-4 space-y-4">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    <input type="hidden" name="action" value="update_settings">
                    
                    <div class="flex items-center">
                        <input type="checkbox" name="maintenance_mode" id="maintenance_mode" 
                               <?= ($settings['maintenance_mode'] ?? '0') === '1' ? 'checked' : '' ?>
                               class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                        <label for="maintenance_mode" class="ml-2 block text-sm text-gray-900">
                            Enable Maintenance Mode
                        </label>
                    </div>
                    
                    <div class="pt-4">
                        <button type="submit" class="bg-gray-600 text-white px-4 py-2 rounded-md hover:bg-gray-700">
                            <i class="fas fa-save"></i> Save System Settings
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/chatbot_widget.php'; ?>

<?php include 'includes/footer.php'; ?>
