<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login · TransiStock</title><link rel="icon" href="{{ asset('images/logo-transistock.webp') }}"><link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
</head>
<body class="login-page">
    <div class="login-decoration decoration-one"></div><div class="login-decoration decoration-two"></div>
    <main class="login-card">
        <div class="login-brand"><img src="{{ asset('images/logo-transistock.webp') }}" alt="TransiStock"><div><strong>TransiStock</strong><small>Inventory Management System</small></div></div>
        <div class="login-intro"><span class="eyebrow">SELAMAT DATANG KEMBALI</span><h1>Kelola stok lebih mudah.</h1><p>Masuk untuk mengakses dashboard persediaan dan transaksi Anda.</p></div>
        @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
        <form method="POST" action="{{ route('login.submit') }}" class="form-stack">@csrf
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" required autofocus autocomplete="email">
            <label for="password">Password</label>
            <div class="password-field">
                <input id="password" type="password" name="password" placeholder="Masukkan password" required autocomplete="current-password">
                <button type="button" class="password-toggle" data-password-toggle aria-controls="password" aria-label="Tampilkan password" aria-pressed="false" title="Tampilkan password">
                    <svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>
                    <svg class="icon-eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.94 10.94 0 0 1 12 19c-7 0-11-7-11-7a21.8 21.8 0 0 1 5.06-5.94"/><path d="M9.9 4.24A10.94 10.94 0 0 1 12 5c7 0 11 7 11 7a21.8 21.8 0 0 1-3.06 4.06"/><path d="M1 1l22 22"/><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/></svg>
                </button>
            </div>
            <button class="button button-primary button-block" type="submit">Masuk ke Dashboard <span>→</span></button>
        </form>
        <div class="login-foot">Akses sesuai akun Admin, Manager, atau Kasir.</div>
    </main>
    <script src="{{ asset('assets/js/app.js') }}"></script>
</body>
</html>
