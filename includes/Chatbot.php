<?php
/**
 * Chatbot Integration Class
 * Handles AI-powered customer support chatbot
 */

require_once __DIR__ . '/../config/config.php';

class Chatbot {
    private $db;
    private $settings;
    private $client;
    private $apiKey;
    private $apiUrl;
    private $platform;
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->loadSettings();
        $this->initializeAI();
    }
    
    /**
     * Load chatbot settings
     */
    private function loadSettings() {
        $stmt = $this->db->prepare("SELECT setting_key, setting_value FROM chatbot_settings");
        $stmt->execute();
        $results = $stmt->fetchAll();
        
        $this->settings = [];
        foreach ($results as $row) {
            $this->settings[$row['setting_key']] = $row['setting_value'];
        }
    }
    
    /**
     * Initialize AI settings
     */
    private function initializeAI() {
        $stmt = $this->db->prepare("SELECT setting_key, setting_value FROM settings WHERE setting_key LIKE 'ai_%'");
        $stmt->execute();
        $aiSettings = $stmt->fetchAll();
        
        foreach ($aiSettings as $setting) {
            if ($setting['setting_key'] === 'ai_api_url') {
                $this->apiUrl = $setting['setting_value'];
            }
            if ($setting['setting_key'] === 'ai_api_key') {
                $this->apiKey = $setting['setting_value'];
            }
            if ($setting['setting_key'] === 'ai_platform') {
                $this->platform = $setting['setting_value'];
            }
        }
        
        // Extract key from URL if not set separately
        if (empty($this->apiKey) && strpos($this->apiUrl, 'key=') !== false) {
            preg_match('/key=([^&]+)/', $this->apiUrl, $matches);
            if (!empty($matches[1])) {
                $this->apiKey = $matches[1];
            }
        }
    }
    
    /**
     * Check if chatbot is enabled
     */
    public function isEnabled() {
        return ($this->settings['chatbot_enabled'] ?? '0') === '1';
    }
    
    /**
     * Get chatbot name
     */
    public function getName() {
        return $this->settings['chatbot_name'] ?? 'Support Assistant';
    }
    
    /**
     * Get chatbot title
     */
    public function getTitle() {
        return $this->settings['chatbot_title'] ?? 'Support Assistant';
    }
    
    /**
     * Get system prompt
     */
    public function getSystemPrompt() {
        return $this->settings['system_prompt'] ?? 'You are a helpful support assistant.';
    }
    
    /**
     * Get allowed tables to read
     */
    public function getAllowedTables() {
        $tables = [];
        
        if (($this->settings['allow_read_services'] ?? '0') === '1') {
            $tables[] = 'services';
        }
        if (($this->settings['allow_read_projects'] ?? '0') === '1') {
            $tables[] = 'projects';
        }
        if (($this->settings['allow_read_skills'] ?? '0') === '1') {
            $tables[] = 'skills';
        }
        if (($this->settings['allow_read_certificates'] ?? '0') === '1') {
            $tables[] = 'certificates';
        }
        
        return $tables;
    }
    
    /**
     * Get context from allowed databases
     */
    private function getContext() {
        $context = "";
        $allowedTables = $this->getAllowedTables();
        
        try {
            // Services
            if (in_array('services', $allowedTables)) {
                $stmt = $this->db->prepare("SELECT title, description, price FROM services WHERE is_active = 1 LIMIT 20");
                $stmt->execute();
                $services = $stmt->fetchAll();
                if (!empty($services)) {
                    $context .= "AVAILABLE SERVICES:\n";
                    foreach ($services as $service) {
                        $context .= "- {$service['title']}: {$service['description']} (Price: {$service['price']})\n";
                    }
                    $context .= "\n";
                }
            }
            
            // Projects
            if (in_array('projects', $allowedTables)) {
                $stmt = $this->db->prepare("SELECT name, description, tech_stack FROM projects LIMIT 20");
                $stmt->execute();
                $projects = $stmt->fetchAll();
                if (!empty($projects)) {
                    $context .= "COMPLETED PROJECTS:\n";
                    foreach ($projects as $project) {
                        $tech = $project['tech_stack'] ?? 'Various';
                        $context .= "- {$project['name']}: {$project['description']} (Tech: {$tech})\n";
                    }
                    $context .= "\n";
                }
            }
            
            // Skills
            if (in_array('skills', $allowedTables)) {
                $stmt = $this->db->prepare("SELECT s.name, sc.name as category FROM skills s LEFT JOIN skill_categories sc ON s.category_id = sc.id LIMIT 30");
                $stmt->execute();
                $skills = $stmt->fetchAll();
                if (!empty($skills)) {
                    $context .= "EXPERTISE AREAS:\n";
                    $categories = [];
                    foreach ($skills as $skill) {
                        $cat = $skill['category'] ?? 'Other';
                        if (!isset($categories[$cat])) {
                            $categories[$cat] = [];
                        }
                        $categories[$cat][] = $skill['name'];
                    }
                    foreach ($categories as $cat => $names) {
                        $context .= "$cat: " . implode(', ', $names) . "\n";
                    }
                    $context .= "\n";
                }
            }
            
            // Certificates
            if (in_array('certificates', $allowedTables)) {
                $stmt = $this->db->prepare("SELECT title, institute, issue_date FROM certificates LIMIT 20");
                $stmt->execute();
                $certs = $stmt->fetchAll();
                if (!empty($certs)) {
                    $context .= "CERTIFICATIONS:\n";
                    foreach ($certs as $cert) {
                        $context .= "- {$cert['title']} (Issued by {$cert['institute']} on {$cert['issue_date']})\n";
                    }
                    $context .= "\n";
                }
            }
        } catch (Exception $e) {
            error_log("Chatbot context building error: " . $e->getMessage());
        }
        
        return $context;
    }
    
    /**
     * Generate response using AI
     */
    public function generateResponse($userMessage) {
        if (!$this->isEnabled()) {
            return "Chatbot is currently disabled.";
        }
        
        if (empty($this->apiUrl) || empty($this->apiKey)) {
            return "Chatbot is not properly configured. Please contact support.";
        }
        
        $context = $this->getContext();
        $systemPrompt = $this->getSystemPrompt();
        
        // Add formatting instruction to system prompt
        $formattingInstruction = "\n\nRESPONSE FORMAT GUIDELINES:\n" .
                                "- Use # for main headings\n" .
                                "- Use ## for subheadings\n" .
                                "- Use regular text for paragraphs\n" .
                                "- Use - for bullet lists\n" .
                                "- Use ```bash for bash code blocks\n" .
                                "- Use ```cmd for command line examples\n" .
                                "- Use ```sql for database code\n" .
                                "- Use [text](url) for links\n" .
                                "- Use | to create tables with proper formatting\n" .
                                "- Use **text** for bold emphasis\n" .
                                "- Use *text* for italic emphasis\n" .
                                "- Keep responses well-organized with proper spacing";
        
        $systemPrompt = $systemPrompt . $formattingInstruction;
        // Build complete prompt
        $fullPrompt = $systemPrompt . "\n\n" . 
                     "COMPANY INFORMATION:\n" . $context . "\n" .
                     "User Question: " . $userMessage;
        
        try {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $this->apiUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
            
            if ($this->platform === 'gemini') {
                $requestBody = json_encode([
                    'contents' => [
                        [
                            'parts' => [
                                ['text' => $fullPrompt]
                            ]
                        ]
                    ]
                ]);
                curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            } else {
                // Fallback for other platforms
                $requestBody = json_encode([
                    'prompt' => $fullPrompt
                ]);
                curl_setopt($ch, CURLOPT_HTTPHEADER, [
                    'Authorization: Bearer ' . $this->apiKey,
                    'Content-Type: application/json'
                ]);
            }
            
            curl_setopt($ch, CURLOPT_POSTFIELDS, $requestBody);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error = curl_error($ch);
            curl_close($ch);
            
            if ($error) {
                error_log("Chatbot cURL error: " . $error);
                return "I'm temporarily unavailable. Please try again later.";
            }
            
            if ($httpCode !== 200 && $httpCode !== 201) {
                error_log("Chatbot API error - HTTP $httpCode: " . substr($response, 0, 500));
                return "I'm having trouble responding right now. Please contact support directly.";
            }
            
            // Parse response based on platform
            $responseData = json_decode($response, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                error_log("Chatbot JSON decode error: " . json_last_error_msg());
                return "I'm unable to process your request right now. Please try again.";
            }
            
            if ($this->platform === 'gemini') {
                // Check for API errors in response
                if (!empty($responseData['error'])) {
                    error_log("Gemini API error: " . json_encode($responseData['error']));
                    return "I'm having trouble responding. Please try again.";
                }
                
                // Extract text from Gemini response
                if (!empty($responseData['candidates']) && is_array($responseData['candidates'])) {
                    if (!empty($responseData['candidates'][0]['content']['parts'][0]['text'])) {
                        $text = $responseData['candidates'][0]['content']['parts'][0]['text'];
                        if (!empty(trim($text))) {
                            return $text;
                        }
                    }
                }
                
                error_log("Chatbot: Unexpected Gemini response structure: " . json_encode($responseData));
                return "I couldn't generate a proper response. Please try again.";
            }
            
            // For other platforms
            if (!empty($responseData['choices'][0]['text'])) {
                return $responseData['choices'][0]['text'];
            }
            
            error_log("Chatbot: Unexpected API response structure: " . json_encode($responseData));
            return "I'm unable to process your request right now. Please try again.";
            
        } catch (Exception $e) {
            error_log("Chatbot Exception: " . $e->getMessage());
            return "An error occurred. Please contact support.";
        }
    }
    
    /**
     * Get all chatbot settings for admin
     */
    public function getAllSettings() {
        return $this->settings;
    }
    
    /**
     * Update chatbot setting
     */
    public function updateSetting($key, $value) {
        try {
            $stmt = $this->db->prepare("INSERT INTO chatbot_settings (setting_key, setting_value) VALUES (?, ?) 
                                       ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
            $stmt->execute([$key, $value]);
            
            // Reload settings
            $this->loadSettings();
            
            return true;
        } catch (Exception $e) {
            return false;
        }
    }
}
