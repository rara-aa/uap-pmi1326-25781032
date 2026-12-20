<?php
require_once __DIR__ . '/../api/_bootstrap.php';
header('Content-Type: text/html; charset=utf-8');

if (!empty($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login — Koperasi Kampus</title>
</head>
<body style="font-family:sans-serif;max-width:340px;margin:80px auto;padding:0 16px;">
  <h2>Login Staff Koperasi</h2>
  <form id="loginForm">
    <input type="text" id="username" placeholder="Username" value="admin_koperasi" required style="width:100%;padding:8px;margin-bottom:8px;box-sizing:border-box;"><br>
    <input type="password" id="password" placeholder="Password" required style="width:100%;padding:8px;margin-bottom:12px;box-sizing:border-box;"><br>
    <button type="submit" style="width:100%;padding:8px;cursor:pointer;">Login</button>
  </form>
  <p id="msg" style="color:#b3261e;"></p>

  <script>
    document.getElementById('loginForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const msgEl = document.getElementById('msg');
      msgEl.textContent = '';

      try {
        const res = await fetch('../api/auth/login.php', {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            username: document.getElementById('username').value.trim(),
            password: document.getElementById('password').value
          })
        });

        const raw = await res.text();
        let data = {};
        try {
          data = JSON.parse(raw);
        } catch {
          msgEl.textContent = `Respons bukan JSON (HTTP ${res.status})`;
          return;
        }

        if (res.ok && data.ok) {
          window.location.href = 'index.php';
        } else {
          msgEl.textContent = data.message || `Login gagal (HTTP ${res.status})`;
        }
      } catch (err) {
        msgEl.textContent = 'Gagal menghubungi server: ' + err.message;
      }
    });
  </script>
</body>
</html>
