
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Masuk · Pendapatan Icon+</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: Arial, Helvetica, sans-serif;
            color: #16465a;
            background:
                radial-gradient(circle at 10% 15%, rgba(94, 210, 225, .22), transparent 35%),
                radial-gradient(circle at 90% 85%, rgba(75, 199, 214, .20), transparent 35%),
                linear-gradient(135deg, #e5f8f8, #eaf8f9 55%, #dff5f5);
        }

        .login-page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
            position: relative;
            overflow: hidden;
        }

        .background-pattern {
            position: absolute;
            width: 80%;
            height: 55%;
            top: 25%;
            left: 10%;
            opacity: .22;
            pointer-events: none;
            background-image:
                linear-gradient(rgba(30, 145, 160, .18) 1px, transparent 1px),
                linear-gradient(90deg, rgba(30, 145, 160, .18) 1px, transparent 1px);
            background-size: 42px 42px;
            mask-image: linear-gradient(to bottom, transparent, black, transparent);
        }

        .login-wrapper {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 416px;
        }

        .login-card {
            background: #fff;
            border: 1px solid #e0eeee;
            border-radius: 17px;
            padding: 34px 33px 27px;
            box-shadow: 0 12px 35px rgba(24, 94, 107, .12);
            position: relative;
            overflow: hidden;
        }

        .login-card::before {
            content: "";
            position: absolute;
            height: 6px;
            top: 0;
            left: 0;
            right: 0;
            background: linear-gradient(90deg, #08a9b9, #45c4d0, #006779);
        }

        .brand {
            text-align: center;
            margin-bottom: 27px;
        }

        .brand img {
            display: block;
            width: 150px;
            height: 58px;
            object-fit: contain;
            margin: 0 auto 13px;
        }

        .brand-label {
            color: #24717d;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            margin-bottom: 10px;
        }

        .brand h1 {
            font-size: 20px;
            font-weight: 800;
            color: #075b6c;
            margin: 0 0 8px;
        }

        .brand p {
            color: #708991;
            font-size: 13px;
            line-height: 1.5;
            margin: 0;
        }

        .form-group {
            margin-bottom: 17px;
        }

        .form-label {
            display: block;
            font-size: 12px;
            font-weight: 700;
            color: #286778;
            margin-bottom: 7px;
        }

        .input-wrapper {
            position: relative;
        }

        .input-icon {
            position: absolute;
            top: 50%;
            left: 13px;
            transform: translateY(-50%);
            color: #668b96;
            width: 18px;
            height: 18px;
            pointer-events: none;
        }

        .form-input {
            width: 100%;
            height: 43px;
            border: 1px solid #d5e6e8;
            border-radius: 11px;
            padding: 0 42px 0 39px;
            font-size: 13px;
            color: #244b58;
            outline: none;
            background: white;
            transition: .2s;
        }

        .form-input::placeholder {
            color: #a0acb9;
        }

        .form-input:focus {
            border-color: #12a5b5;
            box-shadow: 0 0 0 3px rgba(18, 165, 181, .10);
        }

        .password-toggle {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            border: 0;
            background: none;
            color: #668b96;
            cursor: pointer;
            padding: 3px;
        }

        .password-toggle svg {
            width: 18px;
            height: 18px;
        }

        .remember-row {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 3px 0 19px;
            color: #718891;
            font-size: 12px;
        }

        .remember-row input {
            width: 15px;
            height: 15px;
            accent-color: #079eaf;
            cursor: pointer;
        }

        .login-button {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 9px;
            width: 100%;
            height: 43px;
            border: none;
            border-radius: 11px;
            color: white;
            background: #08a3b4;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 5px 12px rgba(8, 163, 180, .19);
            transition: .2s;
        }

        .login-button:hover {
            background: #087d8e;
            transform: translateY(-1px);
        }

        .login-button svg {
            width: 17px;
            height: 17px;
        }

        .error-box {
            border: 1px solid #fecaca;
            background: #fff1f2;
            color: #be123c;
            border-radius: 10px;
            padding: 11px 13px;
            font-size: 12px;
            margin-bottom: 18px;
        }

        .error-box p + p {
            margin-top: 4px;
        }

        .bottom-note {
            text-align: center;
            color: #77929a;
            font-size: 11px;
            margin-top: 17px;
        }

        @media (max-width: 480px) {
            .login-card {
                padding: 31px 23px 25px;
            }

            .login-page {
                padding: 20px 15px;
            }
        }
    </style>
</head>

<body>
    <main class="login-page">

        <div class="background-pattern"></div>

        <div class="login-wrapper">

            <section class="login-card">

                <div class="brand">
                    <img
                        src="{{ asset('images/logo-pln-iconplus.webp') }}"
                        alt="Logo PLN Icon Plus"
                    >

                    <div class="brand-label">
                        PLN Icon Plus · SBU Regional Sumbagsel
                    </div>

                    <h1>Masuk Panel Admin</h1>

                    <p>
                        Kelola unggahan data pendapatan &amp; sales
                        performance.
                    </p>
                </div>

                @if($errors->any())
                    <div role="alert" class="error-box">
                        @foreach($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('login.store') }}">
                    @csrf

                    <div class="form-group">
                        <label for="email" class="form-label">
                            Email
                        </label>

                        <div class="input-wrapper">
                            <svg class="input-icon" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor"
                                stroke-width="1.7">
                                <rect x="3" y="5" width="18" height="14"
                                    rx="2"/>
                                <path d="m3 7 9 6 9-6"/>
                            </svg>

                            <input
                                id="email"
                                name="email"
                                type="email"
                                value="{{ old('email') }}"
                                autocomplete="username"
                                placeholder="nama@iconpln.co.id"
                                required
                                autofocus
                                class="form-input"
                            >
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="password" class="form-label">
                            Password
                        </label>

                        <div class="input-wrapper">
                            <svg class="input-icon" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor"
                                stroke-width="1.7">
                                <rect x="4" y="10" width="16" height="11"
                                    rx="2"/>
                                <path d="M8 10V7a4 4 0 0 1 8 0v3"/>
                            </svg>

                            <input
                                id="password"
                                name="password"
                                type="password"
                                autocomplete="current-password"
                                placeholder="Masukkan password"
                                required
                                class="form-input"
                            >

                            <button
                                type="button"
                                class="password-toggle"
                                id="toggle-password"
                                aria-label="Tampilkan password"
                            >
                                <svg id="eye-icon" viewBox="0 0 24 24"
                                    fill="none" stroke="currentColor"
                                    stroke-width="1.7">
                                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <label class="remember-row">
                        <input
                            type="checkbox"
                            name="remember"
                            value="1"
                        >
                        <span>Ingat saya di perangkat ini</span>
                    </label>

                    <button type="submit" class="login-button">
                        <svg viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2">
                            <path d="M10 17l5-5-5-5"/>
                            <path d="M15 12H3"/>
                            <path d="M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/>
                        </svg>
                        Masuk ke Panel Admin
                    </button>
                </form>

            </section>

            <p class="bottom-note">
                Sistem Monitoring Pendapatan PLN Icon Plus
                <br>
                SBU Regional Sumbagsel
            </p>

        </div>
    </main>

    <script>
        document.getElementById('toggle-password').addEventListener('click', function () {
            const password = document.getElementById('password');
            const visible = password.type === 'password';

            password.type = visible ? 'text' : 'password';

            this.setAttribute(
                'aria-label',
                visible ? 'Sembunyikan password' : 'Tampilkan password'
            );
        });
    </script>
</body>
</html>
