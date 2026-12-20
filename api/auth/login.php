<?php
require_once __DIR__ . '/../_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(405, ['ok' => false, 'message' => 'Gunakan metode POST']);
}

$input = getJsonInput();
$username = trim($input['username'] ?? $_POST['username'] ?? '');
$password = (string)($input['password'] ?? $_POST['password'] ?? '');

if ($username === '' || $password === '') {
    jsonResponse(400, ['ok' => false, 'message' => 'Username dan password wajib diisi']);
}

$pdo = getDb();
$stmt = $pdo->prepare('SELECT id, username, password_hash, role FROM users WHERE username = ? LIMIT 1');
$stmt->execute([$username]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password_hash'])) {
    jsonResponse(401, ['ok' => false, 'message' => 'Username atau password salah']);
}

$_SESSION['user'] = [
    'id' => (int)$user['id'],
    'username' => $user['username'],
    'role' => $user['role'],
];

jsonResponse(200, [
    'ok' => true,
    'message' => 'Login berhasil',
    'user' => $_SESSION['user'],
]);
