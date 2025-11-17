<?php
require_once __DIR__ . '/config/config.php';

$database = new Database();
$db = $database->getConnection();

$success = '';
$error = '';
$newsletter_success = '';
$newsletter_error = '';

// Handle newsletter subscription
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'subscribe') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $newsletter_error = 'Invalid request';
    } else {
        $subscriber_email = sanitize($_POST['subscriber_email']);
        $subscriber_name = sanitize($_POST['subscriber_name'] ?? '');
        
        // Check if already subscribed
        $stmt = $db->prepare("SELECT id FROM subscribers WHERE email = ? AND is_active = 1");
        $stmt->execute([$subscriber_email]);
        
        if ($stmt->rowCount() > 0) {
            $newsletter_error = 'You are already subscribed!';
        } else {
            // Check if email exists but inactive
            $stmt = $db->prepare("SELECT id FROM subscribers WHERE email = ? AND is_active = 0");
            $stmt->execute([$subscriber_email]);
            
            if ($stmt->rowCount() > 0) {
                // Reactivate subscription
                $stmt = $db->prepare("UPDATE subscribers SET is_active = 1, unsubscribed_at = NULL, subscribed_at = NOW() WHERE email = ?");
                $stmt->execute([$subscriber_email]);
                $newsletter_success = 'Welcome back! You have been resubscribed to our newsletter.';
            } else {
                // Add new subscriber
                $verification_token = bin2hex(random_bytes(50));
                $stmt = $db->prepare("INSERT INTO subscribers (email, name, verification_token, subscribed_at) VALUES (?, ?, ?, NOW())");
                $stmt->execute([$subscriber_email, $subscriber_name, $verification_token]);
                
                // Send verification email
                require_once __DIR__ . '/includes/Email.php';
                $emailService = new Email();
                $emailService->sendSubscriptionVerification($subscriber_email, $subscriber_name, $verification_token);
                
                $newsletter_success = 'Thank you for subscribing! Please check your email to verify your subscription.';
            }
        }
    }
}

// Handle contact form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['action'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request';
    } else {
        $name = sanitize($_POST['name']);
        $email = sanitize($_POST['email']);
        $subject = sanitize($_POST['subject']);
        $message = sanitize($_POST['message']);
        
        // AI spam detection
        require_once __DIR__ . '/includes/AI.php';
        $ai = new AI();
        $isSpam = $ai->detectSpam($message, $email, $name);
        $priority = $ai->categorizeMessage($subject, $message);
        
        if ($isSpam) {
            $priority = 'spam';
        }
        
        // Save to database
        $stmt = $db->prepare("INSERT INTO messages (name, email, subject, message, priority, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $email, $subject, $message, $priority, $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT']]);
        
        // Send emails
        require_once __DIR__ . '/includes/Email.php';
        $emailService = new Email();
        
        // Auto-reply to user
        $emailService->sendContactAutoReply($name, $email);
        
        // Notify admin
        $emailService->sendAdminMessageNotification([
            'name' => $name,
            'email' => $email,
            'subject' => $subject,
            'message' => $message
        ]);
        
        $success = 'Thank you for your message! We will get back to you soon.';
        
        // Track analytics
        $stmt = $db->prepare("INSERT INTO visits_analytics (page_url, page_type, ip_address, user_agent, visit_date, visit_time) VALUES (?, ?, ?, ?, CURDATE(), CURTIME())");
        $stmt->execute([$_SERVER['REQUEST_URI'], 'contact', $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT']]);
    }
}

// Get about info for contact details
$stmt = $db->query("SELECT * FROM about LIMIT 1");
$about = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact - <?= htmlspecialchars($about['name'] ?? 'Portfolio') ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <!-- Navigation (same as index.php) -->
    <nav class="bg-white shadow-lg fixed w-full top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <a href="<?= BASE_URL ?>" class="text-2xl font-bold text-blue-600">
                        <?= htmlspecialchars($about['name'] ?? 'Portfolio') ?>
                    </a>
                </div>
                <div class="hidden md:flex items-center space-x-8">
                    <a href="<?= BASE_URL ?>" class="text-gray-700 hover:text-blue-600">Home</a>
                    <a href="<?= BASE_URL ?>about.php" class="text-gray-700 hover:text-blue-600">About</a>
                    <a href="<?= BASE_URL ?>skills.php" class="text-gray-700 hover:text-blue-600">Skills</a>
                    <a href="<?= BASE_URL ?>services.php" class="text-gray-700 hover:text-blue-600">Services</a>
                    <a href="<?= BASE_URL ?>projects.php" class="text-gray-700 hover:text-blue-600">Projects</a>
                    <a href="<?= BASE_URL ?>certificates.php" class="text-gray-700 hover:text-blue-600">Certificates</a>
                    <a href="<?= BASE_URL ?>contact.php" class="bg-blue-600 text-white px-4 py-2 rounded-md">Contact</a>
                </div>
            </div>
        </div>
    </nav>
    
    <!-- Contact Section -->
    <section class="pt-32 pb-20 px-4">
        <div class="max-w-7xl mx-auto">
            <div class="text-center mb-12">
                <h1 class="text-4xl md:text-5xl font-bold text-gray-900 mb-4">Get In Touch</h1>
                <p class="text-xl text-gray-600">Have a question or want to work together?</p>
            </div>
            
            <?php if ($success): ?>
                <div class="max-w-2xl mx-auto mb-6 rounded-md bg-green-50 p-4">
                    <p class="text-sm text-green-800 text-center"><?= htmlspecialchars($success) ?></p>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="max-w-2xl mx-auto mb-6 rounded-md bg-red-50 p-4">
                    <p class="text-sm text-red-800 text-center"><?= htmlspecialchars($error) ?></p>
                </div>
            <?php endif; ?>
            
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Contact Info -->
                <div class="lg:col-span-1">
                    <div class="bg-white rounded-lg shadow-lg p-6">
                        <h3 class="text-xl font-bold text-gray-900 mb-6">Contact Information</h3>
                        
                        <?php if ($about['email']): ?>
                            <div class="flex items-start mb-4">
                                <i class="fas fa-envelope text-blue-600 text-xl mr-4 mt-1"></i>
                                <div>
                                    <p class="font-medium text-gray-900">Email</p>
                                    <a href="mailto:<?= htmlspecialchars($about['email']) ?>" 
                                       class="text-gray-600 hover:text-blue-600">
                                        <?= htmlspecialchars($about['email']) ?>
                                    </a>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($about['phone']): ?>
                            <div class="flex items-start mb-4">
                                <i class="fas fa-phone text-blue-600 text-xl mr-4 mt-1"></i>
                                <div>
                                    <p class="font-medium text-gray-900">Phone</p>
                                    <a href="tel:<?= htmlspecialchars($about['phone']) ?>" 
                                       class="text-gray-600 hover:text-blue-600">
                                        <?= htmlspecialchars($about['phone']) ?>
                                    </a>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($about['location']): ?>
                            <div class="flex items-start mb-4">
                                <i class="fas fa-map-marker-alt text-blue-600 text-xl mr-4 mt-1"></i>
                                <div>
                                    <p class="font-medium text-gray-900">Location</p>
                                    <p class="text-gray-600"><?= htmlspecialchars($about['location']) ?></p>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <div class="mt-8 pt-6 border-t">
                            <p class="font-medium text-gray-900 mb-4">Follow Me</p>
                            <div class="flex space-x-4">
                                <?php if ($about['github_url']): ?>
                                    <a href="<?= htmlspecialchars($about['github_url']) ?>" target="_blank" 
                                       class="text-gray-600 hover:text-blue-600 text-2xl">
                                        <i class="fab fa-github"></i>
                                    </a>
                                <?php endif; ?>
                                <?php if ($about['linkedin_url']): ?>
                                    <a href="<?= htmlspecialchars($about['linkedin_url']) ?>" target="_blank" 
                                       class="text-gray-600 hover:text-blue-600 text-2xl">
                                        <i class="fab fa-linkedin"></i>
                                    </a>
                                <?php endif; ?>
                                <?php if ($about['twitter_url']): ?>
                                    <a href="<?= htmlspecialchars($about['twitter_url']) ?>" target="_blank" 
                                       class="text-gray-600 hover:text-blue-600 text-2xl">
                                        <i class="fab fa-twitter"></i>
                                    </a>
                                <?php endif; ?>
                                <?php if ($about['instagram_url']): ?>
                                    <a href="<?= htmlspecialchars($about['instagram_url']) ?>" target="_blank" 
                                       class="text-gray-600 hover:text-blue-600 text-2xl">
                                        <i class="fab fa-instagram"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Contact Form -->
                <div class="lg:col-span-2">
                    <div class="bg-white rounded-lg shadow-lg p-8">
                        <h3 class="text-xl font-bold text-gray-900 mb-6">Send Me a Message</h3>
                        <form method="POST" class="space-y-6">
                            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Your Name *</label>
                                    <input type="text" name="name" required 
                                           class="w-full border border-gray-300 rounded-md px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Your Email *</label>
                                    <input type="email" name="email" required 
                                           class="w-full border border-gray-300 rounded-md px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                </div>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Subject *</label>
                                <input type="text" name="subject" required 
                                       class="w-full border border-gray-300 rounded-md px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Message *</label>
                                <textarea name="message" rows="6" required 
                                          class="w-full border border-gray-300 rounded-md px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                            </div>
                            
                            <div>
                                <button type="submit" 
                                        class="w-full bg-blue-600 text-white px-6 py-3 rounded-md hover:bg-blue-700 transition font-medium">
                                    <i class="fas fa-paper-plane mr-2"></i> Send Message
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Newsletter Subscription Section -->
    <section class="bg-gradient-to-r from-blue-600 to-blue-800 text-white py-16 px-4">
        <div class="max-w-4xl mx-auto text-center">
            <h2 class="text-3xl md:text-4xl font-bold mb-4">
                <i class="fas fa-bell mr-2"></i> Stay Updated
            </h2>
            <p class="text-lg text-blue-100 mb-8">
                Subscribe to our newsletter and be the first to know when new projects, certificates, and services are added!
            </p>
            
            <?php if ($newsletter_success): ?>
                <div class="max-w-2xl mx-auto mb-6 rounded-md bg-green-50 p-4">
                    <p class="text-sm text-green-800 text-center"><?= htmlspecialchars($newsletter_success) ?></p>
                </div>
            <?php endif; ?>
            
            <?php if ($newsletter_error): ?>
                <div class="max-w-2xl mx-auto mb-6 rounded-md bg-red-50 p-4">
                    <p class="text-sm text-red-800 text-center"><?= htmlspecialchars($newsletter_error) ?></p>
                </div>
            <?php endif; ?>
            
            <form method="POST" class="max-w-2xl mx-auto flex flex-col md:flex-row gap-3">
                <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                <input type="hidden" name="action" value="subscribe">
                
                <input type="text" name="subscriber_name" placeholder="Your Name (Optional)" 
                       class="flex-1 px-4 py-3 rounded-md text-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-400">
                
                <input type="email" name="subscriber_email" placeholder="Your Email Address" required
                       class="flex-1 px-4 py-3 rounded-md text-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-400">
                
                <button type="submit" 
                        class="bg-white text-blue-600 px-8 py-3 rounded-md hover:bg-blue-50 transition font-bold whitespace-nowrap">
                    <i class="fas fa-envelope-circle-check mr-2"></i> Subscribe
                </button>
            </form>
            
            <p class="text-sm text-blue-100 mt-4">
                <i class="fas fa-shield-alt mr-1"></i> We respect your privacy. Unsubscribe at any time.
            </p>
        </div>
    </section>
    
    <!-- Footer -->
    <footer class="bg-gray-900 text-white py-12">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <p>&copy; <?= date('Y') ?> <?= htmlspecialchars($about['name'] ?? 'Portfolio') ?>. All rights reserved.</p>
        </div>
    </footer>
    
    <!-- Include Chatbot Widget -->
    <?php require_once __DIR__ . '/includes/chatbot_widget.php'; ?>
</body>
</html>
