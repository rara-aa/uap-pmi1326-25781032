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
  <title>Login Staff — Koperasi Kampus</title>
  <style>
    * { box-sizing: border-box; }
    body {
      margin: 0;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 20px;
      font-family: Arial, sans-serif;
      background: linear-gradient(135deg, #eef4fa 0%, #f7f7f7 100%);
      color: #222;
    }
    .card {
      width: 100%;
      max-width: 390px;
      background: #fff;
      border: 1px solid #dde4ec;
      border-radius: 12px;
      padding: 28px 24px;
      box-shadow: 0 10px 28px rgba(31, 78, 121, 0.08);
    }
    .brand {
      text-align: center;
      margin-bottom: 22px;
    }
    .logo {
      width: 48px;
      height: 48px;
      margin: 0 auto 10px;
      border-radius: 12px;
      background: #1f4e79;
      color: #fff;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 20px;
      font-weight: bold;
    }
    .brand h2 {
      margin: 0;
      font-size: 21px;
      color: #1f4e79;
    }
    .brand p {
      margin: 6px 0 0;
      font-size: 13px;
      color: #666;
    }
    .field {
      margin-bottom: 14px;
    }
    .field label {
      display: block;
      font-size: 13px;
      font-weight: bold;
      margin-bottom: 6px;
      color: #333;
    }
    .field input {
      width: 100%;
      padding: 10px 12px;
      border: 1px solid #c5cdd6;
      border-radius: 8px;
      font-size: 14px;
      outline: none;
      transition: border-color 0.15s, box-shadow 0.15s;
    }
    .field input:focus {
      border-color: #1f4e79;
      box-shadow: 0 0 0 3px rgba(31, 78, 121, 0.12);
    }
    .pass-wrap {
      position: relative;
    }
    .pass-wrap input {
      padding-right: 76px;
    }
    .toggle-pass {
      position: absolute;
      right: 8px;
      top: 50%;
      transform: translateY(-50%);
      background: none;
      border: none;
      color: #1f4e79;
      font-size: 12px;
      font-weight: bold;
      cursor: pointer;
      padding: 4px 6px;
    }
    .btn-submit {
      width: 100%;
      padding: 11px;
      border: none;
      border-radius: 8px;
      background: #1f4e79;
      color: #fff;
      font-size: 14px;
      font-weight: bold;
      cursor: pointer;
      transition: background 0.15s;
      margin-top: 4px;
    }
    .btn-submit:hover { background: #183d60; }
    .btn-submit:disabled { background: #8fa6bd; cursor: not-allowed; }
    .alert {
      display: none;
      margin-top: 14px;
      padding: 10px 12px;
      border-radius: 8px;
      font-size: 13px;
      background: #fde2e1;
      color: #9e1c17;
      border: 1px solid #f5c2c0;
    }
    .alert.show { display: block; }
    .hint {
      margin-top: 18px;
      padding-top: 14px;
      border-top: 1px solid #edf0f3;
      font-size: 12px;
      color: #777;
      text-align: center;
    }
  </style>
</head>
<body>
  <div class="card">
    <div class="brand">
      <div class="logo">KK</div>
      <h2>Koperasi Kampus</h2>
      <p>Panel Kasir &amp; Asisten AI — Login Staff</p>
    </div>

    <form id="loginForm">
      <div class="field">
        <label for="username">Username</label>
        <input type="text" id="username" placeholder="Masukkan username" value="admin_koperasi" autocomplete="username" required>
      </div>

      <div class="field">
        <label for="password">Password</label>
        <div class="pass-wrap">
          <input type="password" id="password" placeholder="Masukkan password" autocomplete="current-password" required>
          <button type="button" class="toggle-pass" id="togglePass">Lihat</button>
        </div>
      </div>

      <button type="submit" class="btn-submit" id="submitBtn">Masuk ke Panel</button>
    </form>

    <div id="msg" class="alert" role="alert"></div>

    <div class="hint">
      Khusus pengurus/penjaga koperasi yang terdaftar.
    </div>
  </div>

  <script>
    const passInput = document.getElementById('password');
    const togglePass = document.getElementById('togglePass');
    const submitBtn = document.getElementById('submitBtn');
    const msgEl = document.getElementById('msg');

    togglePass.addEventListener('click', () => {
      const isHidden = passInput.type === 'password';
      passInput.type = isHidden ? 'text' : 'password';
      togglePass.textContent = isHidden ? 'Sembunyi' : 'Lihat';
    });

    function showError(text) {
      msgEl.textContent = text;
      msgEl.classList.add('show');
    }

    document.getElementById('loginForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      msgEl.classList.remove('show');
      msgEl.textContent = '';

      submitBtn.disabled = true;
      submitBtn.textContent = 'Memproses...';

      try {
        const res = await fetch('../api/auth/login.php', {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            username: document.getElementById('username').value.trim(),
            password: passInput.value
          })
        });

        const raw = await res.text();
        let data = {};
        try {
          data = JSON.parse(raw);
        } catch {
          showError(`Respons server bukan JSON (HTTP ${res.status})`);
          return;
        }

        if (res.ok && data.ok) {
          window.location.href = 'index.php';
        } else {
          showError(data.message || `Login gagal (HTTP ${res.status})`);
        }
      } catch (err) {
        showError('Gagal menghubungi server: ' + err.message);
      } finally {
        submitBtn.disabled = false;
        submitBtn.textContent = 'Masuk ke Panel';
      }
    });
  </script>
</body>
</html>
