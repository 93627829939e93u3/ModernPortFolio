<?php
/**
 * AI Integration Class
 * Handles AI-powered features (summaries, detection, chatbot)
 */

// Load vendor autoload if exists
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}
require_once __DIR__ . '/../config/config.php';

class AI {
    private $db;
    private $client;
    private $apiKey;
    private $apiUrl;
    private $platform;
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        
        $settings = $this->getSettings();
        $this->apiKey = $settings['ai_api_key'] ?? '';
        $this->apiUrl = $settings['ai_api_url'] ?? '';
        $this->platform = $settings['ai_platform'] ?? 'gemini';
        
        // If API key is not set separately, try to extract from URL (for backward compatibility)
        if (empty($this->apiKey) && strpos($this->apiUrl, 'key=') !== false) {
            preg_match('/key=([^&]+)/', $this->apiUrl, $matches);
            if (!empty($matches[1])) {
                $this->apiKey = $matches[1];
            }
        }
        
        if (class_exists('GuzzleHttp\Client')) {
            $this->client = new \GuzzleHttp\Client([
                'timeout' => 30
            ]);
        }
    }
    
    /**
     * Get AI settings
     */
    private function getSettings() {
        $stmt = $this->db->prepare("SELECT setting_key, setting_value FROM settings WHERE setting_key LIKE 'ai_%'");
        $stmt->execute();
        $results = $stmt->fetchAll();
        
        $settings = [];
        foreach ($results as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
        
        return $settings;
    }
    
    /**
     * Generate text completion
     */
    private function complete($prompt, $maxTokens = 500) {
        // Check if client is available
        if (!$this->client) {
            return ""; // Return empty string if AI not available
        }
        
        if (empty($this->apiKey) || empty($this->apiUrl)) {
            return "";
        }
        
        try {
            // Detect API type based on URL
            $isGemini = strpos($this->apiUrl, 'generativelanguage.googleapis.com') !== false;
            $isBuildpicoapps = strpos($this->apiUrl, 'buildpicoapps.com') !== false;
            
            if ($isGemini) {
                // Google Gemini API format
                $response = $this->client->post($this->apiUrl, [
                    'headers' => [
                        'Content-Type' => 'application/json'
                    ],
                    'json' => [
                        'contents' => [
                            [
                                'parts' => [
                                    ['text' => $prompt]
                                ]
                            ]
                        ]
                    ]
                ]);
            } elseif ($isBuildpicoapps) {
                // buildpicoapps.com format - the API key is passed in the URL (pk parameter already in URL)
                // Just send the prompt as a simple POST request
                $response = $this->client->post($this->apiUrl, [
                    'headers' => [
                        'Content-Type' => 'application/json'
                    ],
                    'json' => [
                        'prompt' => $prompt
                    ]
                ]);
            } else {
                // Standard OpenAI-compatible format
                $response = $this->client->post($this->apiUrl, [
                    'headers' => [
                        'Authorization' => 'Bearer ' . $this->apiKey,
                        'Content-Type' => 'application/json'
                    ],
                    'json' => [
                        'model' => 'gpt-3.5-turbo',
                        'messages' => [
                            ['role' => 'user', 'content' => $prompt]
                        ],
                        'max_tokens' => $maxTokens,
                        'temperature' => 0.7
                    ]
                ]);
            }
            
            $data = json_decode($response->getBody(), true);
            
            // Handle different response formats
            if ($isGemini) {
                // Gemini API response format
                return $data['candidates'][0]['content']['parts'][0]['text'] ?? '';
            } elseif ($isBuildpicoapps) {
                // buildpicoapps returns the response directly or in a 'response' field
                return $data['response'] ?? $data ?? '';
            } else {
                // OpenAI format
                return $data['choices'][0]['message']['content'] ?? '';
            }
        } catch (\Exception $e) {
            error_log("AI API Error: " . $e->getMessage());
            return "";
        }
    }
    
    /**
     * Generate skill summary
     */
    public function generateSkillSummary($skillName, $category) {
        $prompt = "Write a brief professional summary about the skill '{$skillName}' in the context of {$category}. Use exactly 20-30 words. Focus on its importance and use cases.";
        $result = $this->complete($prompt, 100);
        return $this->limitWords($result, 30);
    }
    
    /**
     * Generate service description
     */
    public function generateServiceDescription($serviceName, $brief = '') {
        $prompt = "Write a professional description for a service called '{$serviceName}'. ";
        if ($brief) {
            $prompt .= "Context: {$brief}. ";
        }
        $prompt .= "Make it engaging and highlight benefits. Use exactly 20-30 words.";
        $result = $this->complete($prompt, 100);
        return $this->limitWords($result, 30);
    }
    
    /**
     * Generate project summary
     */
    public function generateProjectSummary($projectName, $description = '', $files = []) {
        $prompt = "Generate a concise project summary for '{$projectName}'. ";
        
        if ($description) {
            $prompt .= "Description: {$description}. ";
        }
        
        if (is_array($files) && !empty($files)) {
            $fileList = implode(', ', array_slice($files, 0, 10));
            $prompt .= "Project contains: {$fileList}. ";
        }
        
        $prompt .= "Summarize what this project does in exactly 20-30 words.";
        $result = $this->complete($prompt, 100);
        return $this->limitWords($result, 30);
    }
    
    /**
     * Detect tech stack from files
     */
    public function detectTechStack($files) {
        $techStack = [];
        
        foreach ($files as $file) {
            $ext = pathinfo($file, PATHINFO_EXTENSION);
            $basename = basename($file);
            
            // Detect by file extension
            $extMap = [
                'js' => 'JavaScript',
                'jsx' => 'React',
                'ts' => 'TypeScript',
                'tsx' => 'React + TypeScript',
                'py' => 'Python',
                'php' => 'PHP',
                'html' => 'HTML',
                'css' => 'CSS',
                'scss' => 'SASS',
                'vue' => 'Vue.js',
                'java' => 'Java',
                'cpp' => 'C++',
                'c' => 'C',
                'go' => 'Go',
                'rs' => 'Rust',
                'rb' => 'Ruby',
                'swift' => 'Swift',
                'kt' => 'Kotlin'
            ];
            
            if (isset($extMap[$ext])) {
                $techStack[$extMap[$ext]] = true;
            }
            
            // Detect by filename
            $fileMap = [
                'package.json' => 'Node.js',
                'composer.json' => 'PHP/Composer',
                'requirements.txt' => 'Python',
                'Gemfile' => 'Ruby',
                'pom.xml' => 'Maven',
                'build.gradle' => 'Gradle',
                'Cargo.toml' => 'Rust',
                'go.mod' => 'Go',
                'tailwind.config.js' => 'Tailwind CSS',
                'webpack.config.js' => 'Webpack',
                'vite.config.js' => 'Vite',
                'next.config.js' => 'Next.js',
                'nuxt.config.js' => 'Nuxt.js',
                'angular.json' => 'Angular',
                'vue.config.js' => 'Vue.js'
            ];
            
            if (isset($fileMap[$basename])) {
                $techStack[$fileMap[$basename]] = true;
            }
        }
        
        return array_keys($techStack);
    }
    
    /**
     * Generate project tags
     */
    public function generateProjectTags($projectName, $description, $techStack) {
        $tech = implode(', ', $techStack);
        $prompt = "Generate 5-7 relevant tags for a project called '{$projectName}'. Description: {$description}. Tech: {$tech}. Return only comma-separated tags.";
        $response = $this->complete($prompt, 100);
        
        if (empty($response)) {
            return [];
        }
        
        return array_map('trim', explode(',', $response));
    }
    
    /**
     * Detect spam in message
     */
    public function detectSpam($message, $email, $name) {
        $prompt = "Analyze if this contact form submission is spam. Name: {$name}, Email: {$email}, Message: {$message}. Reply with only 'spam' or 'legitimate'.";
        $response = strtolower(trim($this->complete($prompt, 10)));
        
        if (empty($response)) {
            return false; // Default to not spam if AI unavailable
        }
        
        return strpos($response, 'spam') !== false;
    }
    
    /**
     * Categorize message priority
     */
    public function categorizeMessage($subject, $message) {
        $prompt = "Categorize this message priority. Subject: {$subject}, Message: {$message}. Reply with only: 'low', 'normal', or 'high'.";
        $response = strtolower(trim($this->complete($prompt, 10)));
        
        if (in_array($response, ['low', 'normal', 'high'])) {
            return $response;
        }
        return 'normal';
    }
    
    /**
     * Generate about summary
     */
    public function generateAboutSummary($name, $skills, $experience = '') {
        $skillList = implode(', ', $skills);
        $prompt = "Write a professional 'About Me' summary for {$name}, a developer skilled in: {$skillList}. ";
        if ($experience) {
            $prompt .= "Experience: {$experience}. ";
        }
        $prompt .= "Make it engaging, professional, and around 100 words.";
        return $this->complete($prompt, 250);
    }
    
    /**
     * Generate certificate description
     */
    public function generateCertificateDescription($title, $institute) {
        $prompt = "Write a brief professional description for a certificate titled '{$title}' from {$institute}. Explain its value in exactly 20-30 words.";
        $result = $this->complete($prompt, 100);
        return $this->limitWords($result, 30);
    }
    
    /**
     * Chatbot response
     */
    public function chatbotResponse($userMessage, $context = []) {
        $contextStr = '';
        if (!empty($context)) {
            $contextStr = "Context about the portfolio:\n" . json_encode($context, JSON_PRETTY_PRINT) . "\n\n";
        }
        
        $prompt = $contextStr . "User asks: {$userMessage}\n\nProvide a helpful, friendly response based on the portfolio context.";
        return $this->complete($prompt, 300);
    }
    
    /**
     * Get chatbot context from database
     */
    public function getChatbotContext() {
        $context = [];
        
        // Get about info
        $stmt = $this->db->prepare("SELECT name, tagline, summary FROM about LIMIT 1");
        $stmt->execute();
        $context['about'] = $stmt->fetch();
        
        // Get skills
        $stmt = $this->db->prepare("SELECT name FROM skills LIMIT 10");
        $stmt->execute();
        $context['skills'] = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Get services
        $stmt = $this->db->prepare("SELECT title FROM services WHERE is_active = 1 LIMIT 5");
        $stmt->execute();
        $context['services'] = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Get projects
        $stmt = $this->db->prepare("SELECT name, summary FROM projects LIMIT 5");
        $stmt->execute();
        $context['projects'] = $stmt->fetchAll();
        
        return $context;
    }
    
    /**
     * Scan code for vulnerabilities
     */
    public function scanCodeVulnerabilities($code, $language) {
        $prompt = "Analyze this {$language} code for security vulnerabilities:\n\n{$code}\n\nList any security issues found or reply 'No issues found'.";
        return $this->complete($prompt, 300);
    }
    
    /**
     * Limit text to a maximum number of words
     */
    private function limitWords($text, $maxWords = 30) {
        if (empty($text)) {
            return $text;
        }
        
        $words = preg_split('/\s+/', trim($text), -1, PREG_SPLIT_NO_EMPTY);
        
        if (count($words) <= $maxWords) {
            return $text;
        }
        
        $limited = array_slice($words, 0, $maxWords);
        return implode(' ', $limited) . '...';
    }
}
