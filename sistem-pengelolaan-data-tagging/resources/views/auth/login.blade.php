
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | SISTEM PENGELOLAAN DATA TAGGING</title>

    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">

    <link rel="stylesheet" href="{{ asset('css/auth/login.css') }}">

    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body>

    <!-- VIDEO BACKGROUND -->
    <div class="video-background">

        <video autoplay muted loop playsinline preload="auto">
            <source src="{{ asset('videos/tagging-background3.mp4') }}" type="video/mp4">
        </video>

        <div class="video-overlay"></div>
        <div class="video-color-overlay"></div>

    </div>

    <!-- DEKORASI BACKGROUND -->
    <div class="background-decoration decoration-one"></div>
    <div class="background-decoration decoration-two"></div>
    <div class="background-decoration decoration-three"></div>

    <!-- LOGIN -->
    <main class="login-wrapper">

        <div class="login-card">

            <div class="card-top-accent"></div>

            <!-- HEADER -->
            <div class="login-header">

                <div class="logo-container">
                    <img src="{{ asset('images/logo-tagging.png') }}"
                        alt="Logo Sistem Pengelolaan Data Tagging">
                </div>

                

                <h1>
                    SISTEM PENGELOLAAN
                    <BR>
                    DATA TAGGING
                </h1>

                <div class="header-divider">
                    <span></span>
                </div>

            </div>

            <!-- CONTENT -->
            <div class="login-content">

                <div class="welcome-section">

                  

                    <h2>Selamat Datang!</h2>

                    <p>
                        Silakan masuk untuk mengakses Sistem Pengelolaan
                        Data Tagging BPS Provinsi Sumatera Selatan
                    </p>

                </div>

                @if ($errors->any())
                    <div class="login-alert">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <!-- FORM LOGIN -->
                <form action="{{ route('login.process') }}" method="POST">

                    @csrf

                    <div class="form-group">

                        <label for="username">Username</label>

                        <div class="input-wrapper">

                            <span class="input-icon">
                                <i class="fa-solid fa-user"></i>
                            </span>

                            <input
                                type="text"
                                id="username"
                                name="username"
                                placeholder="Masukkan username"
                                value="{{ old('username') }}"
                                autocomplete="username"
                                required
                                autofocus>

                        </div>

                    </div>

                    <div class="form-group">

                        <label for="password">Password</label>

                        <div class="input-wrapper">

                            <span class="input-icon">
                                <i class="fa-solid fa-lock"></i>
                            </span>

                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="Masukkan password"
                                autocomplete="current-password"
                                required>

                            <button
                                type="button"
                                class="toggle-password"
                                id="togglePassword"
                                aria-label="Tampilkan password">

                                <i class="fa-solid fa-eye"></i>

                            </button>

                        </div>

                    </div>

                    <button type="submit" class="login-button">

                        <span class="button-content">
                            <i class="fa-solid fa-right-to-bracket"></i>
                            Masuk
                        </span>

                        <span class="button-shine"></span>

                    </button>

                </form>

            </div>

            <!-- FOOTER -->
            <div class="login-footer">

                <div class="footer-line"></div>

                <p>
                    Hak Cipta &copy; {{ date('Y') }}
                    <strong>
                        Badan Pusat Statistik Provinsi Sumatera Selatan
                    </strong>
                </p>

            </div>

        </div>

    </main>

    <!-- TOGGLE PASSWORD -->
    <script>
        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');

        togglePassword.addEventListener('click', function () {

            const isPassword = passwordInput.type === 'password';

            passwordInput.type = isPassword ? 'text' : 'password';

            this.innerHTML = isPassword
                ? '<i class="fa-solid fa-eye-slash"></i>'
                : '<i class="fa-solid fa-eye"></i>';

            this.setAttribute(
                'aria-label',
                isPassword ? 'Sembunyikan password' : 'Tampilkan password'
            );

        });
    </script>

</body>
</html>
