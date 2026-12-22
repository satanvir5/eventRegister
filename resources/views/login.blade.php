<!doctype html><html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Sign in · Primitek Guest Desk</title>
<style>
*{box-sizing:border-box}
html,body{height:100%;margin:0}
body{font:14px/1.4 system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;color:#1f2328;
  display:flex;align-items:center;justify-content:center;padding:16px;position:relative;overflow:hidden;background:#222}
/* blurred copy of the same image as page background */
body::before{content:"";position:fixed;inset:-40px;background:url('/img/login-bg.jpg') center/cover no-repeat;
  filter:blur(22px) saturate(1.15);transform:scale(1.1);z-index:0}
body::after{content:"";position:fixed;inset:0;background:rgba(0,0,0,.28);z-index:0}
.box{position:relative;z-index:1;width:100%;max-width:440px;background:#fff;border-radius:14px;overflow:hidden;
  box-shadow:0 20px 60px rgba(0,0,0,.45)}
.box img{display:block;width:100%;height:auto}
form{padding:16px 18px 18px;display:grid;gap:8px}
h1{margin:0 0 2px;font-size:15px;font-weight:600}
p.sub{margin:0 0 6px;font-size:12px;color:#6b7280}
input{font:inherit;font-size:14px;padding:9px 11px;border:1px solid #d1d5db;border-radius:6px;width:100%}
input:focus{outline:2px solid #c8102e44;border-color:#c8102e}
button{font:inherit;font-size:14px;font-weight:600;padding:9px;border:0;border-radius:6px;background:#c8102e;color:#fff;cursor:pointer}
button:hover{filter:brightness(1.1)}
.err{background:#fde8e8;color:#b91c1c;border-radius:6px;padding:7px 10px;font-size:13px}
</style></head><body>
<div class="box">
  <img src="/img/login.jpg" alt="Primitek Group - A New Chapter Unfolds">
  <form method="post" action="/login">
    @csrf
    <h1>Opening Program · Guest Desk</h1>
    <p class="sub">Sign in with your booth or admin account</p>
    @if(session('msg'))<div class="err">{{ session('msg') }}</div>@endif
    <input name="username" placeholder="Username (admin / booth1 …)" autocapitalize="none" autocomplete="username" autofocus required>
    <input name="password" type="password" placeholder="Password" autocomplete="current-password" required>
    <button>Login</button>
  </form>
</div>
</body></html>
