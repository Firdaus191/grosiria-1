<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} - Grosiria</title>
    <style>
        :root { color-scheme: light; font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
        * { box-sizing: border-box; }
        body { min-height: 100vh; margin: 0; display: grid; place-items: center; padding: 24px; background: linear-gradient(135deg, #fff7f7, #f8fafc 55%, #eff6ff); color: #172033; }
        main { width: min(100%, 480px); padding: 36px; border: 1px solid #e2e8f0; border-radius: 24px; background: #fff; box-shadow: 0 24px 70px rgba(15, 23, 42, .12); text-align: center; }
        .brand { display: inline-grid; width: 52px; height: 52px; place-items: center; border-radius: 16px; background: #cc0808; color: #fff; font-size: 28px; font-weight: 900; }
        .status { margin: 24px 0 8px; color: #cc0808; font-size: 12px; font-weight: 800; letter-spacing: .14em; }
        h1 { margin: 0; font-size: clamp(24px, 6vw, 32px); letter-spacing: -.03em; }
        p { margin: 12px 0 24px; color: #64748b; font-size: 15px; line-height: 1.7; }
        a { display: inline-flex; min-height: 46px; align-items: center; justify-content: center; padding: 0 20px; border-radius: 12px; background: #cc0808; color: #fff; font-size: 14px; font-weight: 800; text-decoration: none; transition: background .2s ease; }
        a:hover { background: #a80707; }
        .help { margin: 20px 0 0; color: #94a3b8; font-size: 12px; }
    </style>
</head>
<body>
    <main>
        <div class="brand" aria-label="Grosiria">G</div>
        <div class="status">{{ $status }}</div>
        <h1>{{ $title }}</h1>
        <p>{{ $message }}</p>
        <a href="{{ request()->is('admin*') ? url('/admin') : url('/') }}">Kembali ke Grosiria</a>
        <div class="help">Jika gangguan berlanjut, silakan hubungi tim Grosiria.</div>
    </main>
</body>
</html>
