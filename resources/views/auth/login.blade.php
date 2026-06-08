<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Login — HELP-IN Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:'Inter',sans-serif;background:linear-gradient(135deg,#0F172A 0%,#1E3A5F 100%);min-height:100vh;display:flex;align-items:center;justify-content:center;}
        .login-wrap{width:100%;max-width:420px;padding:24px;}
        .login-card{background:#fff;border-radius:16px;padding:40px;box-shadow:0 24px 64px rgba(0,0,0,.3);}
        .login-brand{text-align:center;margin-bottom:32px;}
        .login-brand .brand-icon{font-size:40px;margin-bottom:12px;}
        .login-brand h1{font-size:24px;font-weight:800;color:#1E293B;}
        .login-brand p{font-size:14px;color:#64748B;margin-top:4px;}
        .form-group{margin-bottom:18px;}
        .form-label{display:block;font-size:13px;font-weight:600;margin-bottom:6px;color:#1E293B;}
        .form-control{width:100%;height:44px;padding:0 14px;border:1px solid #E2E8F0;border-radius:8px;font-size:14px;font-family:'Inter',sans-serif;outline:none;transition:border-color .15s;}
        .form-control:focus{border-color:#2563EB;box-shadow:0 0 0 3px #DBEAFE;}
        .form-error{font-size:12px;color:#DC2626;margin-top:4px;}
        .btn-login{width:100%;height:44px;background:#2563EB;color:#fff;border:none;border-radius:8px;font-size:15px;font-weight:700;cursor:pointer;transition:background .15s;font-family:'Inter',sans-serif;}
        .btn-login:hover{background:#1D4ED8;}
        .remember-row{display:flex;align-items:center;justify-content:space-between;margin-bottom:18px;font-size:13px;}
        .remember-row label{display:flex;align-items:center;gap:6px;color:#64748B;cursor:pointer;}
        .alert-error{background:#FEE2E2;border:1px solid #FCA5A5;color:#B91C1C;padding:12px 16px;border-radius:8px;font-size:13px;margin-bottom:18px;}
        .footer-note{text-align:center;font-size:12px;color:#94A3B8;margin-top:20px;}
    </style>
</head>
<body>
<div class="login-wrap">
    <div class="login-card">
        <div class="login-brand">
            <div class="brand-icon">🤝</div>
            <h1>HELP-IN Admin</h1>
            <p>Panel Administrasi Internal</p>
        </div>

        @if($errors->any())
            <div class="alert-error">{{ $errors->first() }}</div>
        @endif

        <form action="{{ route('login.post') }}" method="POST">
            @csrf
            <div class="form-group">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" value="{{ old('email') }}" placeholder="admin@helpin.id" required autofocus>
            </div>
            <div class="form-group">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" placeholder="••••••••" required>
            </div>
            <div class="remember-row">
                <label><input type="checkbox" name="remember"> Ingat saya</label>
            </div>
            <button type="submit" class="btn-login">Masuk ke Dashboard</button>
        </form>
    </div>
    <p class="footer-note">© {{ date('Y') }} HELP-IN. Akses terbatas untuk administrator.</p>
</div>
</body>
</html>
