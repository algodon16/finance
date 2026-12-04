<?php 
// driver_check.php - Diagnose PDO driver availability
echo "PDO Available Drivers: " . implode(", ", PDO::getAvailableDrivers()) . "\n";
echo "PHP Version: " . PHP_VERSION . "\n";
echo "PDO MySQL: " . (extension_loaded('pdo_mysql') ? "enabled" : "NOT enabled") . "\n";
echo "MySQLi: " . (extension_loaded('mysqli') ? "enabled" : "NOT enabled") . "\n";
echo "MySQL: " . (extension_loaded('mysql') ? "enabled" : "NOT enabled") . "\n";
$drivers = PDO::getAvailableDrivers();
echo "mysql in drivers: " . (in_array("mysql", $drivers) ? "YES" : "NO") . "\n";
echo "pdo_mysql in drivers: " . (in_array("pdo_mysql", $drivers) ? "YES" : "NO") . "\n";
echo "extension_dir: " . ini_get("extension_dir") . "\n";
echo "\n--- Configuration Check ---\n";
$ini_pdo = @ini_get("extension=pdo_mysql") ? "enabled (ini has pdo_mysql)" : "disabled or not set";
echo "pdo_mysql in php.ini: " . $ini_pdo . "\n";
$ext_dir = ini_get("extension_dir");
echo "extension_dir: " . $ext_dir . "\n";
$dll = $ext_dir . "/php_pdo_mysql.dll";
echo "DLL exists: " . (file_exists($dll) ? "YES at $dll" : "NO") . "\n";