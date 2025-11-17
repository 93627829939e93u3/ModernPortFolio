<?php
/**
 * Diagnostic Script for Poster Generation Errors
 * Run this to identify why poster generation is failing
 */

require_once __DIR__ . '/config/config.php';

echo "<h1>Service Image Generation - Diagnostic Report</h1>";
echo "<hr>";

$issues = [];
$warnings = [];

// 1. Check GD Library
echo "<h2>1. GD Library Check</h2>";
if (extension_loaded('gd')) {
    echo "<p style='color: green;'><strong>✓ GD Library is ENABLED</strong></p>";
    
    // Check GD functions
    $gdFunctions = ['imagecreatetruecolor', 'imagejpeg', 'imagestring', 'imageline'];
    foreach ($gdFunctions as $func) {
        if (function_exists($func)) {
            echo "<p style='color: green;'>✓ Function $func exists</p>";
        } else {
            echo "<p style='color: red;'>✗ Function $func NOT found</p>";
            $issues[] = "GD function $func not available";
        }
    }
} else {
    echo "<p style='color: red;'><strong>✗ GD Library is DISABLED</strong></p>";
    $issues[] = "GD library not enabled - Enable in php.ini";
}

// 2. Check Upload Directory
echo "<h2>2. Upload Directory Check</h2>";
$uploadDir = SERVICE_UPLOAD;
echo "<p>Upload directory: <code>$uploadDir</code></p>";

if (is_dir($uploadDir)) {
    echo "<p style='color: green;'>✓ Directory EXISTS</p>";
    
    if (is_writable($uploadDir)) {
        echo "<p style='color: green;'>✓ Directory is WRITABLE</p>";
        
        // Check permissions
        $perms = substr(sprintf('%o', fileperms($uploadDir)), -4);
        echo "<p>Permissions: $perms</p>";
    } else {
        echo "<p style='color: red;'>✗ Directory is NOT WRITABLE</p>";
        $issues[] = "Upload directory not writable - Run: chmod 755 " . $uploadDir;
    }
} else {
    echo "<p style='color: orange;'>⚠ Directory does NOT exist</p>";
    if (@mkdir($uploadDir, 0755, true)) {
        echo "<p style='color: green;'>✓ Created directory successfully</p>";
    } else {
        echo "<p style='color: red;'>✗ Could not create directory</p>";
        $issues[] = "Cannot create upload directory";
    }
}

// 3. Check Disk Space
echo "<h2>3. Disk Space Check</h2>";
$freeSpace = disk_free_space(__DIR__);
$totalSpace = disk_total_space(__DIR__);
$usedPercent = round(((($totalSpace - $freeSpace) / $totalSpace) * 100), 2);

echo "<p>Total Space: " . formatBytes($totalSpace) . "</p>";
echo "<p>Free Space: " . formatBytes($freeSpace) . "</p>";
echo "<p>Used: " . $usedPercent . "%</p>";

if ($freeSpace < 10485760) { // Less than 10MB
    echo "<p style='color: orange;'>⚠ Low disk space</p>";
    $warnings[] = "Low disk space - may affect image generation";
} else {
    echo "<p style='color: green;'>✓ Sufficient disk space</p>";
}

// 4. Check Database
echo "<h2>4. Database Check</h2>";
try {
    $database = new Database();
    $db = $database->getConnection();
    echo "<p style='color: green;'>✓ Database connection OK</p>";
    
    // Check if services table has image columns
    $stmt = $db->prepare("DESCRIBE services");
    $stmt->execute();
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
    
    $requiredColumns = ['image', 'image_prompt', 'image_generated_at'];
    foreach ($requiredColumns as $col) {
        if (in_array($col, $columns)) {
            echo "<p style='color: green;'>✓ Column '$col' exists</p>";
        } else {
            echo "<p style='color: red;'>✗ Column '$col' MISSING</p>";
            $issues[] = "Database column '$col' missing - Run migration";
        }
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Database connection failed: " . $e->getMessage() . "</p>";
    $issues[] = "Database connection error";
}

// 5. Check PHP Configuration
echo "<h2>5. PHP Configuration Check</h2>";
echo "<p>PHP Version: " . phpversion() . "</p>";
echo "<p>Memory Limit: " . ini_get('memory_limit') . "</p>";
echo "<p>Max Execution Time: " . ini_get('max_execution_time') . " seconds</p>";
echo "<p>Upload Max Size: " . ini_get('upload_max_filesize') . "</p>";

if (ini_get('memory_limit') == '-1' || intval(ini_get('memory_limit')) >= 128) {
    echo "<p style='color: green;'>✓ Memory limit OK</p>";
} else {
    echo "<p style='color: orange;'>⚠ Memory limit may be too low</p>";
    $warnings[] = "Memory limit may be insufficient";
}

// 6. Test Image Creation
echo "<h2>6. Test Image Creation</h2>";
if (extension_loaded('gd')) {
    try {
        $testImage = imagecreatetruecolor(100, 100);
        if ($testImage) {
            $color = imagecolorallocate($testImage, 255, 0, 0);
            imagefilledrectangle($testImage, 0, 0, 100, 100, $color);
            
            $testFile = SERVICE_UPLOAD . 'test_' . time() . '.jpg';
            if (imagejpeg($testImage, $testFile, 90)) {
                echo "<p style='color: green;'>✓ Test image created successfully</p>";
                if (file_exists($testFile)) {
                    echo "<p style='color: green;'>✓ Test image file exists</p>";
                    $fileSize = filesize($testFile);
                    echo "<p>File size: " . formatBytes($fileSize) . "</p>";
                    @unlink($testFile);
                } else {
                    echo "<p style='color: red;'>✗ Test image file not found</p>";
                    $issues[] = "Image file not created despite successful imagejpeg call";
                }
            } else {
                echo "<p style='color: red;'>✗ Failed to save test image</p>";
                $issues[] = "imagejpeg() failed";
            }
            imagedestroy($testImage);
        } else {
            echo "<p style='color: red;'>✗ Failed to create test image resource</p>";
            $issues[] = "imagecreatetruecolor() failed";
        }
    } catch (Exception $e) {
        echo "<p style='color: red;'>✗ Test failed: " . $e->getMessage() . "</p>";
        $issues[] = "Image creation test error: " . $e->getMessage();
    }
}

// 7. Check API Endpoint
echo "<h2>7. API Endpoint Check</h2>";
$apiFile = __DIR__ . '/admin/api/generate_service_image.php';
if (file_exists($apiFile)) {
    echo "<p style='color: green;'>✓ API endpoint file exists</p>";
} else {
    echo "<p style='color: red;'>✗ API endpoint file NOT found</p>";
    $issues[] = "API endpoint file missing";
}

// Summary
echo "<h2>Summary</h2>";
if (empty($issues)) {
    echo "<p style='color: green; font-size: 18px;'><strong>✓ All checks passed! Poster generation should work.</strong></p>";
} else {
    echo "<p style='color: red; font-size: 18px;'><strong>✗ Issues found:</strong></p>";
    echo "<ul>";
    foreach ($issues as $issue) {
        echo "<li style='color: red;'><strong>$issue</strong></li>";
    }
    echo "</ul>";
}

if (!empty($warnings)) {
    echo "<p style='color: orange; font-size: 16px;'><strong>⚠ Warnings:</strong></p>";
    echo "<ul>";
    foreach ($warnings as $warning) {
        echo "<li style='color: orange;'>$warning</li>";
    }
    echo "</ul>";
}

// Helper function
function formatBytes($bytes) {
    $units = ['B', 'KB', 'MB', 'GB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= (1 << (10 * $pow));
    return round($bytes, 2) . ' ' . $units[$pow];
}
?>
