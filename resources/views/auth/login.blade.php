<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Login - Chikumi</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">

    @vite(['resources/css/app.css'])
</head>

<body class="min-h-screen bg-[#FFF9F5] font-poppins">
    <div class="grid min-h-screen w-full grid-cols-1 lg:h-screen lg:grid-cols-2 lg:overflow-hidden">

        <!-- BAGIAN KIRI / BRANDING -->
        <section
            class="relative flex min-h-[240px] flex-col justify-center overflow-hidden bg-[#FF8000] px-6 py-10 sm:px-10 sm:py-12 lg:min-h-full lg:px-14">

            <!-- Dekorasi -->
            <div class="absolute -right-16 -top-16 h-64 w-64 rounded-full bg-[#FFA033] opacity-70"></div>
            <div class="absolute -bottom-20 -left-16 h-64 w-64 rounded-full bg-[#E87500] opacity-80"></div>
            <div class="absolute bottom-20 right-10 h-20 w-20 rounded-full bg-white opacity-10"></div>
            <img src="{{ asset('images/chikumi-1.png') }}" alt="Ilustrasi Chikumi"
                class="absolute right-0 top-0 z-0 h [150px] w-[164px] object-contain object-top">

            <div class="relative z-10">
                <img src="{{ asset('images/logo-putih.png') }}" alt="Ilustrasi Chikumi" class="h [200px] w-[380px]">
                <div class="mt-8 lg:mt-12">
                    <h2 class="text-2xl font-bold italic leading-snug text-white sm:text-3xl lg:text-4xl">
                        Jajan Chikumi
                        <br>
                        jadi lebih mudah.
                    </h2>

                    <p class="text-xm text-white">
                        Pesan Chikumi favoritmu!!
                    </p>
                </div>
            </div>
        </section>


        <!-- BAGIAN KANAN / FORM LOGIN -->
         <section
            class="bg-[#FFF3E6] flex flex-col items-center px-5 py-8 sm:px-10 sm:py-12 lg:h-screen lg:overflow-y-auto lg:px-14 shadow-lg">

            <div class="bg-white p-5 rounded-2xl w-full max-w-2xl my-auto">
            
                <div class="mb-7">
                    <h2 class="text-2xl font-bold text-neutral-800 sm:text-3xl">
                        Masuk ke Akun
                    </h2>

                    <p class="mt-2 text-xs leading-relaxed text-neutral-500">
                        Gunakan email atau nomor WhatsApp dan password.
                    </p>
                </div>

                @if ($errors->any())
                    <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                        {{ $errors->first() }}
                    </div>
                @endif

                <!-- FORM LOGIN -->
                <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
                    @csrf

                    <!-- EMAIL / WHATSAPP -->
                    <div>
                        <label for="email" class="mb-2 block text-sm font-medium text-neutral-700">
                            Email atau No. WhatsApp
                        </label>

                        <div class="relative">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                stroke-width="1.5" stroke="currentColor"
                                class="absolute left-3 top-1/2 size-5 -translate-y-1/2 text-[#FF8000]">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                            </svg>

                            <input type="text" id="email" name="email" value="{{ old('email') }}"
                                placeholder="Masukkan email atau nomor WhatsApp" autocomplete="username" required
                                class="w-full rounded-xl border border-neutral-300 bg-white py-3 pl-11 pr-4 text-sm outline-none transition focus:border-[#FF8000]">
                        </div>
                    </div>


                    <!-- PASSWORD -->
                    <div>
                        <label for="password" class="mb-2 block text-sm font-medium text-neutral-700">
                            Password
                        </label>

                        <div class="relative">
                            <!-- Ikon Gembok (Kiri) -->
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                stroke-width="1.5" stroke="currentColor"
                                class="pointer-events-none absolute left-3 top-1/2 size-5 -translate-y-1/2 text-[#FF8000]">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                            </svg>

                            <!-- Input Password (pr-4 diubah jadi pr-11) -->
                            <input type="password" id="password" name="password" placeholder="Masukkan password"
                                autocomplete="current-password" required
                                class="w-full rounded-xl border border-neutral-300 bg-white py-3 pl-11 pr-11 text-sm outline-none transition focus:border-[#FF8000]">

                            <!-- Tombol Toggle Mata (Kanan) -->
                            <button type="button" id="togglePassword" aria-label="Tampilkan password"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-neutral-400 transition hover:text-[#FF8000] focus:outline-none">
                                <!-- Ikon Mata Terbuka (Default) -->
                                <svg id="eyeOpen" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                    stroke-width="1.5" stroke="currentColor" class="size-5">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                </svg>

                                <!-- Ikon Mata Dicoret (Tersembunyi Awalnya) -->
                                <svg id="eyeClosed" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                    stroke-width="1.5" stroke="currentColor" class="hidden size-5">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <script>
                        const passwordInput = document.getElementById('password');
                        const toggleBtn = document.getElementById('togglePassword');
                        const eyeOpen = document.getElementById('eyeOpen');
                        const eyeClosed = document.getElementById('eyeClosed');

                        toggleBtn.addEventListener('click', () => {
                            const isPassword = passwordInput.type === 'password';
                            passwordInput.type = isPassword ? 'text' : 'password';
                            eyeOpen.classList.toggle('hidden', isPassword);
                            eyeClosed.classList.toggle('hidden', !isPassword);
                        });
                    </script>

                    <!-- TOMBOL LOGIN -->
                    <button type="submit"
                        class="w-full rounded-xl bg-[#FF8000] px-5 py-3.5 text-sm font-semibold text-white shadow-md transition hover:bg-[#FFF3E6] hover:text-[#FF8000]">
                        Masuk
                    </button>

                </form>


                <!-- DAFTAR -->
                <div class="my-6 flex items-center gap-3">
                    <div class="h-px flex-1 bg-neutral-200"></div>
                    <span class="text-xs text-neutral-400">
                        Belum punya akun?
                    </span>
                    <div class="h-px flex-1 bg-neutral-200"></div>
                </div>

                <a href="/register"
                    class="block w-full rounded-xl border border-neutral-200 bg-white px-5 py-3 text-center text-sm font-semibold text-neutral-700">
                    Daftar Sebagai Pelanggan
                </a>

            </div>
        </section>

    </div>

</body>

</html>
