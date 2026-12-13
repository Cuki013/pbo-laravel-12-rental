<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="auth-page">
    <div class="auth-wrap">
        <div class="auth-hero">
            <div class="brand" style="padding: 0; color: #fff;">
                <span class="brand-logo" style="background: rgba(255,255,255,.18); box-shadow: none;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 13l2-5.5A2 2 0 0 1 6.9 6h10.2a2 2 0 0 1 1.9 1.5L21 13v4H3z"/>
                        <circle cx="7.5" cy="17.5" r="1.5"/><circle cx="16.5" cy="17.5" r="1.5"/>
                    </svg>
                </span>
                {{ config('app.name') }}
            </div>
            <div>
                <h2>Kelola armada, pelanggan, dan transaksi sewa dalam satu tempat.</h2>
                <p>Status kendaraan, total biaya, dan denda keterlambatan dihitung otomatis.</p>
            </div>
        </div>

        <div class="auth-form">
            <h1>Masuk</h1>
            <p class="text-muted" style="margin: 4px 0 24px;">Gunakan akun petugas atau admin.</p>

            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            <form action="{{ route('login') }}" method="POST">
                @csrf

                <div class="form-group" style="margin-bottom: 16px;">
                    <label for="email">Email</label>
                    <input type="email" name="email" id="email" class="input @error('email') is-invalid @enderror"
                           value="{{ old('email') }}" placeholder="nama@rental.test" autofocus>
                    @error('email')
                        <span class="error-text">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group" style="margin-bottom: 16px;">
                    <label for="password">Password</label>
                    <input type="password" name="password" id="password" class="input @error('password') is-invalid @enderror" placeholder="••••••••">
                    @error('password')
                        <span class="error-text">{{ $message }}</span>
                    @enderror
                </div>

                <label class="check" style="margin-bottom: 22px;">
                    <input type="checkbox" name="remember"> Ingat saya
                </label>

                <button type="submit" class="btn btn-primary" style="width: 100%;">Masuk</button>
            </form>
        </div>
    </div>
</body>
</html>
