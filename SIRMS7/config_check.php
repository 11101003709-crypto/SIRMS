<?php
require_once __DIR__ . '/includes/config.php';

echo "Configuration file loaded.<br>";
echo "Database host: " . htmlspecialchars($dbHost) . "<br>";
echo "Database name: " . htmlspecialchars($dbName) . "<br>";
echo "Database username: " . htmlspecialchars($dbUser) . "<br>";
echo "Port: " . htmlspecialchars($port) . "<br>";
echo "Password variable: " . (!empty($dbPass) ? "SET" : "EMPTY") . "<br>";
echo "Config file path: " . __DIR__ . "/includes/config.php";