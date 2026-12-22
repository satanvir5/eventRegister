<!doctype html><html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Primitek Guest Desk</title>
<style>
:root{--red:#c8102e;--ink:#1f2328;--mut:#6b7280;--line:#e5e7eb;--bg:#f6f7f9}
*{box-sizing:border-box}
body{margin:0;font:14px/1.4 system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;background:#e9e4df;color:var(--ink);min-height:100vh}
/* blurred brand image behind every page */
body::before{content:"";position:fixed;inset:-40px;background:url('/img/login-bg.jpg') center/cover no-repeat;filter:blur(22px) saturate(1.1);transform:scale(1.1);z-index:-2}
body::after{content:"";position:fixed;inset:0;background:rgba(255,255,255,.50);z-index:-1}
header{position:relative;z-index:6;background:var(--red);color:#fff;height:44px;padding:0 16px;display:flex;gap:14px;align-items:center}
header b{font-size:15px;font-weight:600;flex:1;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
header a{color:#fff;text-decoration:none;font-size:13px;opacity:.9}header a:hover{opacity:1;text-decoration:underline}
header .who{font-size:12px;opacity:.8;background:#0003;padding:2px 8px;border-radius:99px}
main{max-width:1100px;margin:0 auto;padding:12px 16px}
input,select,button{font:inherit;font-size:13.5px;padding:7px 10px;border:1px solid #d1d5db;border-radius:6px;background:#fff;color:var(--ink)}
input:focus,select:focus{outline:2px solid #c8102e44;border-color:var(--red)}
button{cursor:pointer;background:#1f2328;color:#fff;border:0;font-weight:500;padding:7px 14px}
button:hover{filter:brightness(1.15)}
button.red{background:var(--red)}button.grn{background:#15803d}button.gry{background:#6b7280}
button:disabled{opacity:.5;cursor:default}
.card{background:#fff;border:1px solid var(--line);border-radius:8px;padding:12px 14px;margin:10px 0}
.card h3{margin:0 0 8px;font-size:14px;font-weight:600}
.flash{background:#fff7d6;border:1px solid #f0e2a0;padding:8px 12px;border-radius:6px;margin:8px 0;font-size:13px}
table{width:100%;border-collapse:collapse}td,th{padding:5px 6px;border-bottom:1px solid #f0f1f3;text-align:left;font-size:13px}
th{color:var(--mut);font-weight:500}
a{color:#b4112a}
.subnav{display:flex;gap:14px;font-size:13px;margin:2px 0 6px}.subnav a{text-decoration:none;font-weight:600}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:8px}
.stat{background:#fff;border:1px solid var(--line);border-radius:8px;padding:8px 12px}.stat b{display:block;font-size:20px}.stat span{color:var(--mut);font-size:12px}
.scroll{overflow-x:auto}
</style></head><body>
<header><b>Primitek Industries · Opening Program</b>
@auth<span class="who">{{ auth()->user()->booth }}</span>
<a href="/">Desk</a>@if(auth()->user()->role==='admin')<a href="/admin">Admin</a><a href="/admin/guests">Guests</a><a href="/admin/report">Report</a>@endif<a href="/logout">Logout</a>@endauth</header>
<main>
@if(session('msg'))<div class="flash">{{ session('msg') }}</div>@endif
@if($errors->any())<div class="flash">{{ $errors->first() }}</div>@endif
@yield('body')
</main></body></html>
