<?php
/**
 * Email Service Class
 * Handles all email operations using PHPMailer
 */

// Load vendor autoload if exists
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}
require_once __DIR__ . '/../config/config.php';

class Email {
    private $db;
    private $mailer;
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        
        if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
            $this->mailer = new \PHPMailer\PHPMailer\PHPMailer(true);
            $this->configure();
        }
    }
    
    /**
     * Configure PHPMailer with settings from database
     */
    private function configure() {
        $settings = $this->getSettings();
        
        try {
            $this->mailer->isSMTP();
            $this->mailer->Host = $settings['smtp_host'] ?? SMTP_HOST;
            $this->mailer->SMTPAuth = true;
            $this->mailer->Username = $settings['smtp_username'] ?? SMTP_USERNAME;
            $this->mailer->Password = $settings['smtp_password'] ?? SMTP_PASSWORD;
            $this->mailer->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $this->mailer->Port = $settings['smtp_port'] ?? SMTP_PORT;
            $this->mailer->setFrom(
                $settings['smtp_from_email'] ?? SMTP_FROM_EMAIL,
                $settings['smtp_from_name'] ?? SMTP_FROM_NAME
            );
            $this->mailer->isHTML(true);
        } catch (\Exception $e) {
            error_log("Email configuration error: " . $e->getMessage());
        }
    }
    
    /**
     * Get email settings from database
     */
    private function getSettings() {
        $stmt = $this->db->prepare("SELECT setting_key, setting_value FROM settings WHERE setting_key LIKE 'smtp_%'");
        $stmt->execute();
        $results = $stmt->fetchAll();
        
        $settings = [];
        foreach ($results as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
        
        return $settings;
    }
    
    /**
     * Send email
     */
    public function send($to, $subject, $body, $altBody = '') {
        if (!$this->mailer) {
            error_log("PHPMailer not installed. Run: composer install");
            return false;
        }
        
        try {
            $this->mailer->clearAddresses();
            $this->mailer->addAddress($to);
            $this->mailer->Subject = $subject;
            $this->mailer->Body = $this->getTemplate($body);
            $this->mailer->AltBody = $altBody ?: strip_tags($body);
            
            return $this->mailer->send();
        } catch (\Exception $e) {
            error_log("Email send error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send appointment confirmation
     */
    public function sendAppointmentConfirmation($appointment) {
        $subject = "Appointment Confirmation - {$appointment['tracking_id']}";
        $body = "
            <h2>Appointment Confirmed</h2>
            <p>Dear {$appointment['name']},</p>
            <p>Your appointment has been received.</p>
            <p><strong>Tracking ID:</strong> {$appointment['tracking_id']}</p>
            <p><strong>Service:</strong> {$appointment['service']}</p>
            <p><strong>Date:</strong> {$appointment['preferred_date']}</p>
            <p><strong>Time:</strong> {$appointment['preferred_time']}</p>
            <p><strong>Status:</strong> Pending Approval</p>
            <p>We will contact you shortly to confirm your appointment.</p>
        ";
        
        return $this->send($appointment['email'], $subject, $body);
    }
    
    /**
     * Send appointment status update
     */
    public function sendAppointmentUpdate($appointment, $status) {
        $statusMessages = [
            'approved' => 'Your appointment has been approved!',
            'rejected' => 'Unfortunately, your appointment has been declined.',
            'completed' => 'Your appointment has been completed. Thank you!',
            'cancelled' => 'Your appointment has been cancelled.'
        ];
        
        $subject = "Appointment Update - {$appointment['tracking_id']}";
        $body = "
            <h2>Appointment Update</h2>
            <p>Dear {$appointment['name']},</p>
            <p>{$statusMessages[$status]}</p>
            <p><strong>Tracking ID:</strong> {$appointment['tracking_id']}</p>
            <p><strong>Service:</strong> {$appointment['service']}</p>
            <p><strong>Date:</strong> {$appointment['preferred_date']}</p>
            <p><strong>Time:</strong> {$appointment['preferred_time']}</p>
        ";
        
        if (!empty($appointment['admin_notes'])) {
            $body .= "<p><strong>Note:</strong> {$appointment['admin_notes']}</p>";
        }
        
        return $this->send($appointment['email'], $subject, $body);
    }
    
    /**
     * Send contact form auto-reply
     */
    public function sendContactAutoReply($name, $email) {
        $subject = "Thank you for contacting us";
        $body = "
            <h2>Message Received</h2>
            <p>Dear {$name},</p>
            <p>Thank you for reaching out. We have received your message and will get back to you shortly.</p>
            <p>Best regards,<br>Portfolio Team</p>
        ";
        
        return $this->send($email, $subject, $body);
    }
    
    /**
     * Send admin notification for new message
     */
    public function sendAdminMessageNotification($message) {
        $adminEmail = $this->getAdminEmail();
        
        $subject = "New Contact Message: {$message['subject']}";
        $body = "
            <h2>New Contact Message</h2>
            <p><strong>From:</strong> {$message['name']} ({$message['email']})</p>
            <p><strong>Subject:</strong> {$message['subject']}</p>
            <p><strong>Message:</strong></p>
            <p>{$message['message']}</p>
            <p><a href='" . ADMIN_URL . "messages.php'>View in Admin Panel</a></p>
        ";
        
        return $this->send($adminEmail, $subject, $body);
    }
    
    /**
     * Send admin notification for new appointment
     */
    public function sendAdminAppointmentNotification($appointment) {
        $adminEmail = $this->getAdminEmail();
        
        $subject = "New Appointment Request - {$appointment['tracking_id']}";
        $body = "
            <h2>New Appointment Request</h2>
            <p><strong>From:</strong> {$appointment['name']} ({$appointment['email']})</p>
            <p><strong>Service:</strong> {$appointment['service']}</p>
            <p><strong>Date:</strong> {$appointment['preferred_date']}</p>
            <p><strong>Time:</strong> {$appointment['preferred_time']}</p>
            <p><strong>Contact Method:</strong> {$appointment['contact_method']}</p>
            <p><strong>Description:</strong> {$appointment['description']}</p>
            <p><a href='" . ADMIN_URL . "appointments.php'>Manage Appointments</a></p>
        ";
        
        return $this->send($adminEmail, $subject, $body);
    }
    
    /**
     * Send subscription verification email
     */
    public function sendSubscriptionVerification($email, $name, $token) {
        $verifyUrl = BASE_URL . "verify-subscription.php?token={$token}";
        
        $subject = "Confirm your subscription to our newsletter";
        $body = "
            <h2>Welcome to Our Newsletter!</h2>
            <p>Hi " . htmlspecialchars($name ?: 'there') . ",</p>
            <p>Thank you for subscribing to our newsletter. Please confirm your subscription by clicking the link below:</p>
            <p><a href='{$verifyUrl}' class='button'>Confirm Subscription</a></p>
            <p>Or copy and paste this link in your browser:<br>{$verifyUrl}</p>
            <p>If you didn't subscribe, please ignore this email.</p>
        ";
        
        return $this->send($email, $subject, $body);
    }
    
    /**
     * Notify subscribers of new certificate
     */
    public function notifySubscribersNewCertificate($certificate) {
        $stmt = $this->db->prepare("SELECT email, name FROM subscribers WHERE is_active = 1");
        $stmt->execute();
        $subscribers = $stmt->fetchAll();
        
        $subject = "New Certificate: {$certificate['title']}";
        $body = "
            <h2>New Certificate Achievement!</h2>
            <p>We're excited to share that a new certificate has been added to the portfolio:</p>
            <h3>{$certificate['title']}</h3>
            <p><strong>Issuer:</strong> {$certificate['institute']}</p>
            <p><strong>Issued Date:</strong> {$certificate['issue_date']}</p>
            <p>" . ($certificate['description'] ? htmlspecialchars($certificate['description']) : 'Check it out in the portfolio!') . "</p>
            <p><a href='" . BASE_URL . "certificates.php' class='button'>View Certificate</a></p>
        ";
        
        foreach ($subscribers as $subscriber) {
            $this->send($subscriber['email'], $subject, $body);
        }
    }
    
    /**
     * Notify subscribers of new project
     */
    public function notifySubscribersNewProject($project) {
        $stmt = $this->db->prepare("SELECT email, name FROM subscribers WHERE is_active = 1");
        $stmt->execute();
        $subscribers = $stmt->fetchAll();
        
        $subject = "New Project: {$project['name']}";
        $body = "
            <h2>New Project Released!</h2>
            <p>Check out the latest project added to the portfolio:</p>
            <h3>{$project['name']}</h3>
            <p><strong>Tech Stack:</strong> {$project['tech_stack']}</p>
            <p><strong>Description:</strong> " . htmlspecialchars($project['description'] ?? $project['summary']) . "</p>
            " . ($project['github_url'] ? "<p><a href='{$project['github_url']}' class='button'>View on GitHub</a></p>" : '') . "
            " . ($project['live_url'] ? "<p><a href='{$project['live_url']}' class='button'>View Live</a></p>" : '') . "
            <p><a href='" . BASE_URL . "projects.php' class='button'>View All Projects</a></p>
        ";
        
        foreach ($subscribers as $subscriber) {
            $this->send($subscriber['email'], $subject, $body);
        }
    }
    
    /**
     * Notify subscribers of new service
     */
    public function notifySubscribersNewService($service) {
        $stmt = $this->db->prepare("SELECT email, name FROM subscribers WHERE is_active = 1");
        $stmt->execute();
        $subscribers = $stmt->fetchAll();
        
        $subject = "New Service: {$service['title']}";
        $body = "
            <h2>New Service Available!</h2>
            <p>A new service has been added to our offerings:</p>
            <h3>{$service['title']}</h3>
            <p><strong>Price:</strong> {$service['price']}</p>
            <p><strong>Duration:</strong> {$service['duration']}</p>
            <p><strong>Summary:</strong> " . htmlspecialchars($service['summary'] ?? '') . "</p>
            <p>" . htmlspecialchars($service['description'] ?? '') . "</p>
            <p><a href='" . BASE_URL . "services.php' class='button'>View All Services</a></p>
        ";
        
        foreach ($subscribers as $subscriber) {
            $this->send($subscriber['email'], $subject, $body);
        }
    }
    
    /**
     * Newsletter subscription confirmation
     */
    public function sendNewsletterConfirmation($email, $token) {
        $verifyUrl = BASE_URL . "verify-subscription.php?token={$token}";
        
        $subject = "Confirm your subscription";

        $body = "
            <h2>Confirm Your Subscription</h2>
            <p>Thank you for subscribing to our newsletter!</p>
            <p>Please click the link below to confirm your subscription:</p>
            <p><a href='{$verifyUrl}'>Confirm Subscription</a></p>
            <p>If you didn't subscribe, please ignore this email.</p>
        ";
        
        return $this->send($email, $subject, $body);
    }
    
    /**
     * Get admin email
     */
    private function getAdminEmail() {
        $stmt = $this->db->prepare("SELECT email FROM users LIMIT 1");
        $stmt->execute();
        $user = $stmt->fetch();
        return $user['email'] ?? 'admin@portfolio.com';
    }
    
    /**
     * Email template wrapper
     */
    private function getTemplate($content) {
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #0ea5e9; color: white; padding: 20px; text-align: center; }
                .content { background: #f9fafb; padding: 30px; }
                .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
                a { color: #0ea5e9; text-decoration: none; }
                .button { display: inline-block; padding: 12px 24px; background: #0ea5e9; color: white; border-radius: 5px; text-decoration: none; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>Portfolio System</h1>
                </div>
                <div class='content'>
                    {$content}
                </div>
                <div class='footer'>
                    <p>&copy; " . date('Y') . " Portfolio System. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>
        ";
    }
}
