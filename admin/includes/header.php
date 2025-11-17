<!DOCTYPE html>
<html lang="en" class="h-full bg-gray-100">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'Admin Panel' ?> - Portfolio System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="h-full">
    <div class="min-h-full">
        <!-- Navigation -->
        <nav class="bg-gray-800">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex items-center justify-between h-16">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <span class="text-white text-xl font-bold">
                                <i class="fas fa-briefcase"></i> Portfolio Admin
                            </span>
                        </div>
                        <div class="hidden md:block">
                            <div class="ml-10 flex items-baseline space-x-4">
                                <a href="<?= ADMIN_URL ?>index.php" class="text-gray-300 hover:bg-gray-700 hover:text-white px-3 py-2 rounded-md text-sm font-medium">
                                    <i class="fas fa-home"></i> Dashboard
                                </a>
                                <a href="<?= ADMIN_URL ?>about.php" class="text-gray-300 hover:bg-gray-700 hover:text-white px-3 py-2 rounded-md text-sm font-medium">
                                    <i class="fas fa-user"></i> About
                                </a>
                                <a href="<?= ADMIN_URL ?>skills.php" class="text-gray-300 hover:bg-gray-700 hover:text-white px-3 py-2 rounded-md text-sm font-medium">
                                    <i class="fas fa-code"></i> Skills
                                </a>
                                <a href="<?= ADMIN_URL ?>services.php" class="text-gray-300 hover:bg-gray-700 hover:text-white px-3 py-2 rounded-md text-sm font-medium">
                                    <i class="fas fa-briefcase"></i> Services
                                </a>
                                <a href="<?= ADMIN_URL ?>projects.php" class="text-gray-300 hover:bg-gray-700 hover:text-white px-3 py-2 rounded-md text-sm font-medium">
                                    <i class="fas fa-folder"></i> Projects
                                </a>
                                <a href="<?= ADMIN_URL ?>certificates.php" class="text-gray-300 hover:bg-gray-700 hover:text-white px-3 py-2 rounded-md text-sm font-medium">
                                    <i class="fas fa-certificate"></i> Certificates
                                </a>
                                <a href="<?= ADMIN_URL ?>messages.php" class="text-gray-300 hover:bg-gray-700 hover:text-white px-3 py-2 rounded-md text-sm font-medium">
                                    <i class="fas fa-envelope"></i> Messages
                                </a>
                                <a href="<?= ADMIN_URL ?>subscribers.php" class="text-gray-300 hover:bg-gray-700 hover:text-white px-3 py-2 rounded-md text-sm font-medium">
                                    <i class="fas fa-bell"></i> Subscribers
                                </a>
                                <a href="<?= ADMIN_URL ?>appointments.php" class="text-gray-300 hover:bg-gray-700 hover:text-white px-3 py-2 rounded-md text-sm font-medium">
                                    <i class="fas fa-calendar"></i> Appointments
                                </a>
                                <a href="<?= ADMIN_URL ?>chatbot.php" class="text-gray-300 hover:bg-gray-700 hover:text-white px-3 py-2 rounded-md text-sm font-medium">
                                    <i class="fas fa-comments"></i> Chatbot
                                </a>
                            </div>
                        </div>
                    </div>
                    <div class="hidden md:block">
                        <div class="ml-4 flex items-center md:ml-6">
                            <a href="<?= ADMIN_URL ?>settings.php" class="text-gray-300 hover:text-white px-3 py-2">
                                <i class="fas fa-cog"></i>
                            </a>
                            <a href="<?= BASE_URL ?>" target="_blank" class="text-gray-300 hover:text-white px-3 py-2">
                                <i class="fas fa-external-link-alt"></i>
                            </a>
                            <div class="ml-3 relative">
                                <div class="flex items-center">
                                    <span class="text-gray-300 text-sm mr-3"><?= htmlspecialchars($_SESSION['admin_name'] ?? 'Admin') ?></span>
                                    <a href="<?= ADMIN_URL ?>logout.php" class="bg-red-600 text-white px-3 py-2 rounded-md text-sm font-medium hover:bg-red-700">
                                        <i class="fas fa-sign-out-alt"></i> Logout
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </nav>

        <main>
