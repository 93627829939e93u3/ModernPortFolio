<?php
/**
 * MySQL Server Recovery & Status Check
 * Diagnoses and helps recover from MySQL connection issues
 */

session_start();

$status = [];
$errors = [];

// Check MySQL connection
$mysqlConnected = false;
$mysqlError = '';

try {
    $pdo = new PDO('mysql:host=localhost', 'root', '');
    $mysqlConnected = true;
    $status[] = '✓ MySQL server is running and responding';
} catch (PDOException $e) {
    $mysqlError = $e->getMessage();
    $errors[] = '✗ Cannot connect to MySQL: ' . $mysqlError;
}

// Check database exists
$dbExists = false;
if ($mysqlConnected) {
    try {
        $pdo = new PDO('mysql:host=localhost;dbname=portfolio_db', 'root', '');
        $dbExists = true;
        $status[] = '✓ Database "portfolio_db" exists and is accessible';
        
        // Check tables
        $stmt = $pdo->query("SHOW TABLES");
        $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $status[] = '✓ Found ' . count($tables) . ' tables in database';
        
        // Check skill_categories table
        if (in_array('skill_categories', $tables)) {
            $status[] = '✓ Table "skill_categories" exists';
            
            // Check columns
            $colStmt = $pdo->query("SHOW COLUMNS FROM skill_categories");
            $columns = $colStmt->fetchAll(PDO::FETCH_COLUMN);
            
            if (in_array('icon', $columns)) {
                $status[] = '✓ Column "icon" exists in skill_categories';
            } else {
                $errors[] = '✗ Column "icon" is MISSING from skill_categories';
            }
        } else {
            $errors[] = '✗ Table "skill_categories" not found';
        }
        
    } catch (PDOException $e) {
        $errors[] = '✗ Cannot access database: ' . $e->getMessage();
    }
}

// Check XAMPP services
$xamppStatus = [];
$mysqlRunning = false;
$apacheRunning = false;

// Check if mysqld process is running
$output = shell_exec('tasklist /FI "IMAGENAME eq mysqld.exe" 2>NUL');
if (strpos($output, 'mysqld.exe') !== false) {
    $mysqlRunning = true;
    $xamppStatus[] = '✓ MySQL process (mysqld.exe) is running';
} else {
    $xamppStatus[] = '✗ MySQL process (mysqld.exe) is NOT running';
}

// Check if Apache process is running
$output = shell_exec('tasklist /FI "IMAGENAME eq httpd.exe" 2>NUL');
if (strpos($output, 'httpd.exe') !== false) {
    $apacheRunning = true;
    $xamppStatus[] = '✓ Apache process (httpd.exe) is running';
} else {
    $xamppStatus[] = '✗ Apache process (httpd.exe) is NOT running';
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MySQL Recovery</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <div class="min-h-screen py-12 px-4">
        <div class="max-w-4xl mx-auto">
            <div class="bg-white rounded-lg shadow-lg p-8">
                <h1 class="text-3xl font-bold text-gray-900 mb-8">
                    <i class="fas fa-heartbeat mr-2"></i>MySQL Server Status & Recovery
                </h1>

                <!-- XAMPP Services Status -->
                <div class="mb-8">
                    <h2 class="font-bold text-lg text-gray-900 mb-4">
                        <i class="fas fa-server mr-2"></i>XAMPP Services
                    </h2>
                    <div class="space-y-2">
                        <?php foreach ($xamppStatus as $msg): ?>
                            <div class="bg-blue-50 border border-blue-200 rounded-lg p-3">
                                <p class="text-blue-800 text-sm"><?= htmlspecialchars($msg) ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- MySQL Connection Status -->
                <div class="mb-8">
                    <h2 class="font-bold text-lg text-gray-900 mb-4">
                        <i class="fas fa-database mr-2"></i>MySQL Connection
                    </h2>
                    <div class="space-y-2">
                        <?php if ($mysqlConnected): ?>
                            <div class="bg-green-50 border border-green-200 rounded-lg p-3">
                                <p class="text-green-800 text-sm">✓ Connected to MySQL server</p>
                            </div>
                        <?php else: ?>
                            <div class="bg-red-50 border border-red-200 rounded-lg p-3">
                                <p class="text-red-800 text-sm">✗ Cannot connect to MySQL</p>
                                <p class="text-red-700 text-xs mt-1"><?= htmlspecialchars($mysqlError) ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Database Status -->
                <div class="mb-8">
                    <h2 class="font-bold text-lg text-gray-900 mb-4">
                        <i class="fas fa-folder-open mr-2"></i>Database Status
                    </h2>
                    <div class="space-y-2">
                        <?php foreach ($status as $msg): ?>
                            <div class="bg-green-50 border border-green-200 rounded-lg p-3">
                                <p class="text-green-800 text-sm"><?= htmlspecialchars($msg) ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Errors -->
                <?php if (!empty($errors)): ?>
                    <div class="mb-8">
                        <h2 class="font-bold text-lg text-red-900 mb-4">
                            <i class="fas fa-exclamation-circle mr-2"></i>Issues Found
                        </h2>
                        <div class="space-y-2">
                            <?php foreach ($errors as $error): ?>
                                <div class="bg-red-50 border border-red-200 rounded-lg p-3">
                                    <p class="text-red-800 text-sm"><?= htmlspecialchars($error) ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Recovery Actions -->
                <div class="mb-8 bg-yellow-50 border border-yellow-200 rounded-lg p-6">
                    <h2 class="font-bold text-yellow-900 mb-4">
                        <i class="fas fa-wrench mr-2"></i>Recovery Actions
                    </h2>
                    <div class="space-y-3">
                        <div>
                            <p class="font-bold text-yellow-900 mb-2">1. Restart MySQL Server</p>
                            <p class="text-yellow-800 text-sm mb-2">Open XAMPP Control Panel and:</p>
                            <ul class="list-disc list-inside text-yellow-800 text-sm space-y-1 ml-2">
                                <li>Click "Stop" next to MySQL</li>
                                <li>Wait 5 seconds</li>
                                <li>Click "Start" next to MySQL</li>
                                <li>Wait for it to show "Running"</li>
                            </ul>
                        </div>
                        <div class="border-t border-yellow-300 pt-3">
                            <p class="font-bold text-yellow-900 mb-2">2. Check MySQL Error Log</p>
                            <p class="text-yellow-800 text-sm">Location:</p>
                            <code class="block bg-white p-2 rounded text-xs mt-1">C:\xampp\mysql\data\mysql_error.log</code>
                        </div>
                        <div class="border-t border-yellow-300 pt-3">
                            <p class="font-bold text-yellow-900 mb-2">3. Increase MySQL Memory</p>
                            <p class="text-yellow-800 text-sm">Edit: C:\xampp\mysql\bin\my.ini</p>
                            <p class="text-yellow-800 text-sm">Find: max_allowed_packet = 16M</p>
                            <p class="text-yellow-800 text-sm">Change to: max_allowed_packet = 64M</p>
                        </div>
                    </div>
                </div>

                <!-- Status Summary -->
                <?php if ($mysqlConnected && $dbExists && empty($errors)): ?>
                    <div class="bg-green-50 border-2 border-green-200 rounded-lg p-8 text-center">
                        <div class="text-6xl text-green-600 mb-4">✓</div>
                        <h3 class="text-2xl font-bold text-green-900 mb-2">All Systems Operational!</h3>
                        <p class="text-green-800 mb-6">MySQL server is running and database is accessible.</p>
                        <a href="javascript:location.reload()" class="inline-block bg-green-600 text-white px-6 py-3 rounded-lg hover:bg-green-700">
                            <i class="fas fa-sync mr-2"></i>Refresh Status
                        </a>
                    </div>
                <?php elseif (!$mysqlConnected || !$mysqlRunning): ?>
                    <div class="bg-red-50 border-2 border-red-200 rounded-lg p-8 text-center">
                        <div class="text-6xl text-red-600 mb-4">✗</div>
                        <h3 class="text-2xl font-bold text-red-900 mb-2">MySQL Server Offline</h3>
                        <p class="text-red-800 mb-6">MySQL is not running. Please restart it using XAMPP Control Panel.</p>
                        <div class="space-x-2">
                            <a href="javascript:location.reload()" class="inline-block bg-red-600 text-white px-6 py-3 rounded-lg hover:bg-red-700">
                                <i class="fas fa-sync mr-2"></i>Check Again
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="bg-yellow-50 border-2 border-yellow-200 rounded-lg p-8 text-center">
                        <div class="text-6xl text-yellow-600 mb-4">⚠</div>
                        <h3 class="text-2xl font-bold text-yellow-900 mb-2">Issues Detected</h3>
                        <p class="text-yellow-800 mb-6">Please follow the recovery actions above.</p>
                        <a href="javascript:location.reload()" class="inline-block bg-yellow-600 text-white px-6 py-3 rounded-lg hover:bg-yellow-700">
                            <i class="fas fa-sync mr-2"></i>Refresh Status
                        </a>
                    </div>
                <?php endif; ?>

                <!-- Auto Refresh -->
                <div class="mt-8 text-center">
                    <p class="text-gray-600 text-sm">
                        <i class="fas fa-info-circle mr-1"></i>
                        This page auto-refreshes every 10 seconds
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Auto refresh every 10 seconds
        setTimeout(function() {
            location.reload();
        }, 10000);
    </script>
</body>
</html>
