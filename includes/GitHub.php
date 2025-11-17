<?php
/**
 * GitHub Integration Class
 * Handles repository creation, file uploads, commits
 */

// Load vendor autoload if exists
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}
require_once __DIR__ . '/../config/config.php';

class GitHub {
    private $db;
    private $client;
    private $token;
    private $username;
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        
        $settings = $this->getSettings();
        $this->token = $settings['github_token'] ?? '';
        $this->username = $settings['github_username'] ?? '';
        
        if (class_exists('GuzzleHttp\Client')) {
            $this->client = new \GuzzleHttp\Client([
                'base_uri' => 'https://api.github.com/',
                'headers' => [
                    'Authorization' => 'token ' . $this->token,
                    'Accept' => 'application/vnd.github.v3+json',
                    'User-Agent' => 'Portfolio-System'
                ]
            ]);
        }
    }
    
    /**
     * Get GitHub settings
     */
    private function getSettings() {
        $stmt = $this->db->prepare("SELECT setting_key, setting_value FROM settings WHERE setting_key LIKE 'github_%'");
        $stmt->execute();
        $results = $stmt->fetchAll();
        
        $settings = [];
        foreach ($results as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
        
        return $settings;
    }
    
    /**
     * Create repository
     */
    public function createRepository($name, $description = '', $private = false) {
        try {
            $response = $this->client->post('user/repos', [
                'json' => [
                    'name' => $name,
                    'description' => $description,
                    'private' => $private,
                    'auto_init' => false
                ]
            ]);
            
            $data = json_decode($response->getBody(), true);
            return [
                'success' => true,
                'repo_url' => $data['html_url'],
                'clone_url' => $data['clone_url']
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Upload files to repository
     */
    public function uploadFiles($repoName, $files, $commitMessage = 'Initial commit') {
        try {
            foreach ($files as $file) {
                $this->uploadFile($repoName, $file['path'], $file['content'], $commitMessage);
            }
            
            return ['success' => true];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Upload single file
     */
    private function uploadFile($repoName, $path, $content, $message) {
        $encodedContent = base64_encode($content);
        
        $response = $this->client->put("repos/{$this->username}/{$repoName}/contents/{$path}", [
            'json' => [
                'message' => $message,
                'content' => $encodedContent
            ]
        ]);
        
        return json_decode($response->getBody(), true);
    }
    
    /**
     * Update file in repository
     */
    public function updateFile($repoName, $path, $content, $message) {
        try {
            // Get current file SHA
            $response = $this->client->get("repos/{$this->username}/{$repoName}/contents/{$path}");
            $fileData = json_decode($response->getBody(), true);
            $sha = $fileData['sha'];
            
            $encodedContent = base64_encode($content);
            
            $response = $this->client->put("repos/{$this->username}/{$repoName}/contents/{$path}", [
                'json' => [
                    'message' => $message,
                    'content' => $encodedContent,
                    'sha' => $sha
                ]
            ]);
            
            return ['success' => true];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Delete repository
     */
    public function deleteRepository($repoName) {
        try {
            $this->client->delete("repos/{$this->username}/{$repoName}");
            return ['success' => true];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Get repository contents
     */
    public function getRepoContents($repoName, $path = '') {
        try {
            $response = $this->client->get("repos/{$this->username}/{$repoName}/contents/{$path}");
            $data = json_decode($response->getBody(), true);
            return ['success' => true, 'data' => $data];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Upload project from directory
     */
    public function uploadProject($projectPath, $repoName, $description = '') {
        // Create repository
        $result = $this->createRepository($repoName, $description);
        
        if (!$result['success']) {
            return $result;
        }
        
        // Get all files from directory
        $files = $this->getDirectoryFiles($projectPath);
        
        // Upload files
        foreach ($files as $file) {
            $relativePath = str_replace($projectPath . '/', '', $file);
            $content = file_get_contents($file);
            
            try {
                $this->uploadFile($repoName, $relativePath, $content, 'Add ' . basename($file));
            } catch (\Exception $e) {
                error_log("Failed to upload {$relativePath}: " . $e->getMessage());
            }
        }
        
        return [
            'success' => true,
            'repo_url' => $result['repo_url']
        ];
    }
    
    /**
     * Get all files from directory recursively
     */
    private function getDirectoryFiles($dir) {
        $files = [];
        $items = scandir($dir);
        
        foreach ($items as $item) {
            if ($item == '.' || $item == '..') continue;
            
            $path = $dir . '/' . $item;
            
            if (is_dir($path)) {
                $files = array_merge($files, $this->getDirectoryFiles($path));
            } else {
                $files[] = $path;
            }
        }
        
        return $files;
    }
    
    /**
     * Generate README.md if not exists
     */
    public function generateReadme($projectName, $description, $techStack) {
        $readme = "# {$projectName}\n\n";
        $readme .= "{$description}\n\n";
        $readme .= "## Tech Stack\n\n";
        
        foreach ($techStack as $tech) {
            $readme .= "- {$tech}\n";
        }
        
        $readme .= "\n## Installation\n\n";
        $readme .= "```bash\n";
        $readme .= "# Clone repository\n";
        $readme .= "git clone <repository-url>\n\n";
        $readme .= "# Install dependencies\n";
        $readme .= "npm install\n\n";
        $readme .= "# Run project\n";
        $readme .= "npm start\n";
        $readme .= "```\n";
        
        return $readme;
    }
}
