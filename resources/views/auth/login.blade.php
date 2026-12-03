<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
<meta name="theme-color" content="#1e293b">
<link rel="manifest" href="/manifest.webmanifest">
<link rel="icon" href="/icons/logo.svg" type="image/svg+xml">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
<link rel="stylesheet" href="/css/pos.css">
<title>Sign in · 3D Café POS</title>
<style>
  :root {
    --login-bg-1: #1e293b;
    --login-bg-2: #334155;
    --login-accent: #d69b37;
  }
  * { box-sizing: border-box; }
  body { margin: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif; }

  .login-wrap {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
    background: linear-gradient(135deg, var(--login-bg-1) 0%, var(--login-bg-2) 100%);
    position: relative;
    overflow: hidden;
  }
  /* Decorative coffee-cup steam blobs */
  .login-wrap::before,
  .login-wrap::after {
    content: "";
    position: absolute;
    border-radius: 50%;
    background: rgba(214, 155, 55, 0.08);
    pointer-events: none;
  }
  .login-wrap::before { width: 320px; height: 320px; top: -100px; left: -80px; }
  .login-wrap::after  { width: 260px; height: 260px; bottom: -90px; right: -70px; }

  .login-card {
    background: #fff;
    border-radius: 18px;
    padding: 36px 30px 30px;
    width: 100%;
    max-width: 400px;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.35);
    position: relative;
    z-index: 1;
  }

  .login-logo {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    margin-bottom: 14px;
  }
  .login-logo svg { width: 44px; height: 33px; stroke: var(--pos-header); }
  .login-logo h1 {
    font-size: 22px;
    letter-spacing: 3px;
    margin: 0;
    color: var(--pos-header);
  }
  .login-sub {
    text-align: center;
    color: #6b7280;
    font-size: 13px;
    margin: 0 0 22px;
  }

  .field {
    position: relative;
    margin-bottom: 14px;
  }
  .field i {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: #9ca3af;
    font-size: 16px;
    pointer-events: none;
  }
  .field input {
    width: 100%;
    padding: 13px 14px 13px 42px;
    border: 1.5px solid #e5e7eb;
    border-radius: 10px;
    font-size: 15px;
    color: #1f2937;
    background: #fafafa;
    transition: border-color .15s, box-shadow .15s, background .15s;
    outline: none;
  }
  .field input:focus {
    border-color: var(--pos-primary);
    background: #fff;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
  }
  .field input::placeholder { color: #9ca3af; }

  .row-between {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin: 4px 0 18px;
  }
  .remember {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #4b5563;
    font-size: 13px;
    cursor: pointer;
    user-select: none;
  }
  .remember input { width: 16px; height: 16px; accent-color: var(--pos-primary); margin: 0; cursor: pointer; }

  .login-btn {
    width: 100%;
    padding: 14px;
    background: var(--pos-primary);
    color: #fff;
    border: 0;
    border-radius: 10px;
    font-weight: 800;
    font-size: 15px;
    letter-spacing: 1px;
    cursor: pointer;
    transition: background .15s, transform .05s;
  }
  .login-btn:hover { background: var(--pos-primary-dark); }
  .login-btn:active { transform: translateY(1px); }

  .login-error {
    display: flex;
    align-items: center;
    gap: 8px;
    background: #fef2f2;
    color: #b91c1c;
    font-size: 13px;
    padding: 10px 12px;
    border-radius: 8px;
    margin: 0 0 14px;
    border: 1px solid #fecaca;
  }

  .login-footer {
    text-align: center;
    color: #9ca3af;
    font-size: 12px;
    margin-top: 18px;
  }
</style>
</head>
<body>
<div class="login-wrap">
  <form class="login-card" method="post" action="{{ route('login') }}">
    @csrf
    <div class="login-logo">
      <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 90" fill="none" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
        <path d="M42 18 C 38 26, 46 28, 42 36"/>
        <path d="M58 14 C 54 22, 62 24, 58 32"/>
        <path d="M74 18 C 70 26, 78 28, 74 36"/>
        <ellipse cx="60" cy="74" rx="42" ry="7"/>
        <path d="M22 40 L26 68 C27 73, 93 73, 94 68 L98 40 Z"/>
        <path d="M98 46 C 112 46, 112 64, 98 64"/>
      </svg>
      <h1>3D CAFÉ</h1>
    </div>
    <p class="login-sub">Sign in to the point of sale</p>

    @error('email')
    <div class="login-error"><i class="bi bi-exclamation-circle"></i>{{ $message }}</div>
    @enderror

    <div class="field">
      <i class="bi bi-envelope"></i>
      <input type="email" name="email" value="{{ old('email') }}" placeholder="Email address" required autofocus autocomplete="username">
    </div>
    <div class="field">
      <i class="bi bi-lock"></i>
      <input type="password" name="password" placeholder="Password" required autocomplete="current-password">
    </div>

    <div class="row-between">
      <label class="remember"><input type="checkbox" name="remember" value="1"> Remember me</label>
    </div>

    <button type="submit" class="login-btn">SIGN IN</button>

    <p class="login-footer">3D Café Point of Sale &copy; {{ date('Y') }}</p>
  </form>
</div>
</body>
</html>
