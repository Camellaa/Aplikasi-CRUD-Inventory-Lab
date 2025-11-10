<?php
require 'config.php';

// username admin default
$username = 'admin';
// password baru
$new_pass = 'admin123';

// Hash password baru sesuai password_verify()
$hash = password_hash($new_pass, PASSWORD_DEFAULT);

// Update password admin
$stmt = $mysqli->prepare("UPDATE users SET password=? WHERE username=?");
if (!$stmt) {
    die("Prepare failed: " . $mysqli->error);
}
$stmt->bind_param('ss', $hash, $username);
if ($stmt->execute()) {
    echo "✅ Password admin berhasil di-reset menjadi: <b>$new_pass</b><br>";
    echo "Sekarang login di <a href='login.php'>login.php</a> dengan username: <b>$username</b>";
} else {
    echo "❌ Gagal update password: " . $stmt->error;
}
$stmt->close();
$mysqli->close();
?>
