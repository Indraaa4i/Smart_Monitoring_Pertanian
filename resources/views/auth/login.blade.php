<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · Smart Sawah</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700|plus-jakarta-sans:600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/smart-sawah.css', 'resources/css/smart-sawah-tambahan.css'])
</head>
<body>
    <main class="login">
        <section class="login__card" aria-labelledby="judul-login">
            <div class="login__brand">
                <span class="login__logo"><x-icon name="leaf" :size="22" /></span>
                <div>
                    <h1 class="login__title" id="judul-login">Smart Sawah</h1>
                    <p class="login__sub">Masuk untuk memantau sawah Anda</p>
                </div>
            </div>

            <form method="POST" action="{{ route('login.proses') }}" novalidate>
                @csrf

                <label class="login__field">
                    <span>Username</span>
                    <input type="text" name="username" value="{{ old('username') }}"
                           autocomplete="username" autocapitalize="none" autofocus required
                           @error('username') aria-invalid="true" aria-describedby="login-error" @enderror>
                </label>

                <label class="login__field">
                    <span>Password</span>
                    <input type="password" name="password" autocomplete="current-password" required
                           @error('password') aria-invalid="true" aria-describedby="login-error" @enderror>
                </label>

                @if ($errors->any())
                    <p class="login__error" id="login-error" role="alert">{{ $errors->first() }}</p>
                @endif

                <label class="login__ingat">
                    <input type="checkbox" name="ingat" value="1" @checked(old('ingat'))>
                    <span>Ingat saya di perangkat ini</span>
                </label>

                <button type="submit" class="login__btn">Masuk</button>
            </form>

            <p class="login__foot">Lupa password? Hubungi pengelola Smart Sawah.</p>
        </section>
    </main>
</body>
</html>