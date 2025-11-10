<?php
require 'config.php';
$DB_NAME = 'inventory_lab';
if (!$mysqli->select_db($DB_NAME)) {
    $create = $mysqli->query("CREATE DATABASE IF NOT EXISTS `{$DB_NAME}` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
    if (!$create) {
        die('Gagal membuat database: ' . $mysqli->error);
    }
    $mysqli->select_db($DB_NAME);
}
$sql_items = "CREATE TABLE IF NOT EXISTS items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    quantity INT NOT NULL,
    direction ENUM('in','out') NOT NULL,
    notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
if (!$mysqli->query($sql_items)) {
    die('Gagal membuat tabel items: ' . $mysqli->error);
}
$sql_users = "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
if (!$mysqli->query($sql_users)) {
    die('Gagal membuat tabel users: ' . $mysqli->error);
}
$default_user = 'admin';
$default_pass_plain = '12345';
$stmt = $mysqli->prepare("SELECT id FROM users WHERE username = ?");
$stmt->bind_param('s', $default_user);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows === 0) {
    $hash = password_hash($default_pass_plain, PASSWORD_DEFAULT);
    $ins = $mysqli->prepare("INSERT INTO users (username, password) VALUES (?,?)");
    $ins->bind_param('ss', $default_user, $hash);
    $ins->execute();
}
$stmt->close();
echo "Initialization complete. Database and tables are ready.<br>";
echo "Default admin: <strong>admin</strong> / <strong>12345</strong><br>";
echo "Silakan pergi ke <a href='login.php'>login.php</a> untuk masuk.";
?>