<?php
require_once __DIR__ . '/config/config.php';

$database = new Database();
$db = $database->getConnection();

$success = '';
$error = '';

// Get pre-selected service from URL parameter
$preselected_service_id = isset($_GET['service_id']) ? (int)$_GET['service_id'] : 0;

// Get services for dropdown
$stmt = $db->prepare("SELECT * FROM services WHERE is_active = 1 ORDER BY display_order");
$stmt->execute();
$services = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request';
    } else {
        $service_id = (int)$_POST['service_id'];
        $name = sanitize($_POST['name']);
        $email = sanitize($_POST['email']);
        $phone = sanitize($_POST['phone']);
        $preferred_date = sanitize($_POST['preferred_date']);
        $preferred_time = sanitize($_POST['preferred_time']);
        $contact_method = sanitize($_POST['contact_method']);
        $description = sanitize($_POST['description']);
        
        // Validate inputs
        if (empty($service_id) || empty($name) || empty($email) || empty($preferred_date) || empty($preferred_time)) {
            $error = 'Please fill in all required fields';
        } else if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address';
        } else {
            // Generate unique tracking ID
            $tracking_id = 'APT-' . strtoupper(uniqid());
            
            // Save appointment
            $stmt = $db->prepare("INSERT INTO appointments (service_id, tracking_id, name, email, phone, preferred_date, preferred_time, contact_method, description, status) 
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
            
            $stmt->execute([
                $service_id,
                $tracking_id,
                $name,
                $email,
                $phone,
                $preferred_date,
                $preferred_time,
                $contact_method,
                $description
            ]);
            
            // Send confirmation email
            if (file_exists(__DIR__ . '/vendor/autoload.php')) {
                require_once __DIR__ . '/includes/Email.php';
                $emailService = new Email();
                
                // Get service name
                $svc_stmt = $db->prepare("SELECT title FROM services WHERE id = ?");
                $svc_stmt->execute([$service_id]);
                $service = $svc_stmt->fetch();
                
                $appointment = [
                    'tracking_id' => $tracking_id,
                    'name' => $name,
                    'email' => $email,
                    'service' => $service['title'] ?? 'Service',
                    'preferred_date' => $preferred_date,
                    'preferred_time' => $preferred_time,
                    'contact_method' => $contact_method,
                    'description' => $description
                ];
                
                // Send to user
                $emailService->sendAppointmentConfirmation($appointment);
                
                // Notify admin
                $emailService->sendAdminAppointmentNotification($appointment);
            }
            
            $success = "Appointment booked successfully! Your tracking ID is: <strong>$tracking_id</strong>";
        }
    }
}

// Get about info
$stmt = $db->query("SELECT * FROM about LIMIT 1");
$about = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book an Appointment - <?= htmlspecialchars($about['name'] ?? 'Portfolio') ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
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
                    <a href="<?= BASE_URL ?>services.php" class="text-gray-700 hover:text-blue-600">Services</a>
                    <a href="<?= BASE_URL ?>projects.php" class="text-gray-700 hover:text-blue-600">Projects</a>
                    <a href="<?= BASE_URL ?>appointments.php" class="text-blue-600 font-semibold">Appointments</a>
                    <a href="<?= BASE_URL ?>contact.php" class="text-gray-700 hover:text-blue-600">Contact</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="pt-24 pb-12">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Page Header -->
            <div class="text-center mb-12">
                <h1 class="text-4xl font-bold text-gray-900 mb-4">Book an Appointment</h1>
                <p class="text-xl text-gray-600">Schedule a consultation for your project</p>
            </div>

            <!-- Success Alert -->
            <?php if ($success): ?>
                <div class="mb-6 bg-green-50 border border-green-200 rounded-lg p-4">
                    <div class="flex items-start">
                        <div class="flex-shrink-0">
                            <i class="fas fa-check-circle text-green-600 text-2xl"></i>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-lg font-medium text-green-800">Success!</h3>
                            <p class="text-green-700 mt-2"><?= $success ?></p>
                            <p class="text-green-700 mt-2">Check your email for confirmation details.</p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Error Alert -->
            <?php if ($error): ?>
                <div class="mb-6 bg-red-50 border border-red-200 rounded-lg p-4">
                    <div class="flex items-start">
                        <div class="flex-shrink-0">
                            <i class="fas fa-exclamation-circle text-red-600 text-2xl"></i>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-lg font-medium text-red-800">Error</h3>
                            <p class="text-red-700 mt-2"><?= htmlspecialchars($error) ?></p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Appointment Form -->
            <div class="bg-white rounded-lg shadow-lg p-8">
                <form method="POST" class="space-y-6">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">

                    <!-- Service Selection -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Service <span class="text-red-500">*</span>
                        </label>
                        <select name="service_id" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Select a service...</option>
                            <?php foreach ($services as $service): ?>
                                <option value="<?= $service['id'] ?>" <?= $preselected_service_id === $service['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($service['title']) ?>
                                    <?php if (!empty($service['duration'])): ?>
                                        (<?= htmlspecialchars($service['duration']) ?>)
                                    <?php endif; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Name -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Full Name <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="name" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    </div>

                    <!-- Email -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Email Address <span class="text-red-500">*</span>
                        </label>
                        <input type="email" name="email" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    </div>

                    <!-- Phone -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Phone Number
                        </label>
                        <input type="tel" name="phone" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    </div>

                    <!-- Date and Time -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Preferred Date <span class="text-red-500">*</span>
                            </label>
                            <input type="date" name="preferred_date" required min="<?= date('Y-m-d') ?>" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Preferred Time <span class="text-red-500">*</span>
                            </label>
                            <input type="time" name="preferred_time" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                        </div>
                    </div>

                    <!-- Contact Method -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Preferred Contact Method
                        </label>
                        <select name="contact_method" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                            <option value="email">Email</option>
                            <option value="phone">Phone Call</option>
                            <option value="whatsapp">WhatsApp</option>
                            <option value="zoom">Zoom Meeting</option>
                            <option value="meet">Google Meet</option>
                        </select>
                    </div>

                    <!-- Description -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Project Description
                        </label>
                        <textarea name="description" rows="5" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" placeholder="Tell me about your project requirements..."></textarea>
                    </div>

                    <!-- Submit Button -->
                    <div>
                        <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 rounded-lg transition duration-200">
                            <i class="fas fa-calendar-check mr-2"></i> Book Appointment
                        </button>
                    </div>

                    <p class="text-sm text-gray-500 text-center">
                        <i class="fas fa-info-circle"></i> You'll receive a confirmation email with your tracking ID
                    </p>
                </form>
            </div>

            <!-- Info Box -->
            <div class="mt-8 bg-blue-50 border border-blue-200 rounded-lg p-6">
                <h3 class="text-lg font-semibold text-blue-900 mb-2">
                    <i class="fas fa-clock"></i> How It Works
                </h3>
                <ol class="text-blue-800 space-y-2">
                    <li><strong>1.</strong> Select a service and fill in your details</li>
                    <li><strong>2.</strong> Choose your preferred date and time</li>
                    <li><strong>3.</strong> Receive a confirmation email with your tracking ID</li>
                    <li><strong>4.</strong> Wait for approval (you'll be notified via email)</li>
                    <li><strong>5.</strong> Join the meeting at the scheduled time</li>
                </ol>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-gray-900 text-white mt-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <div class="text-center">
                <p>&copy; <?= date('Y') ?> <?= htmlspecialchars($about['name'] ?? 'Portfolio') ?>. All rights reserved.</p>
            </div>
        </div>
    </footer>
</body>
</html>
