<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#2d2b70">
    <title>Masuk · KAI Sarpras Ticketing</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700;800;900&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen !bg-none bg-white text-slate-900 antialiased selection:bg-[#f26924] selection:text-white">
    <div class="grid min-h-screen lg:grid-cols-12">

        {{-- Left Panel: Official KAI Brand Showcase --}}
        <section class="relative flex flex-col justify-between overflow-hidden bg-gradient-to-br from-[#2d2b70] via-[#23215c] to-[#171543] p-8 text-white sm:p-12 lg:col-span-7 lg:p-16">
            {{-- Top KAI Orange Bar --}}
            <div class="absolute inset-x-0 top-0 h-1.5 bg-[#f26924]"></div>

            {{-- Subtle Geometric Speed-Line Accent (KAI Rail Motif) --}}
            <svg class="pointer-events-none absolute -bottom-16 -right-16 h-96 w-96 text-white/[0.04]" viewBox="0 0 200 200" fill="none">
                <path d="M20 180L180 20M60 180L180 60M100 180L180 100" stroke="currentColor" stroke-width="14" stroke-linecap="round"/>
            </svg>

            {{-- Brand Header --}}
            <div class="relative z-10 flex items-center gap-4">
                <span class="font-['Poppins'] text-3xl font-black italic tracking-tight text-white">K<span class="text-[#f26924]">A</span>I</span>
                <span class="h-6 w-px bg-white/25"></span>
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-widest text-slate-300">PT Kereta Api Indonesia (Persero)</p>
                    <p class="font-['Poppins'] text-sm font-bold text-white">Sarpras Ticketing</p>
                </div>
            </div>

            {{-- Hero Copy --}}
            <div class="relative z-10 my-12 max-w-xl lg:my-0">
                <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3.5 py-1.5 text-xs font-semibold tracking-wide text-[#ff9f6d]">
                    <span class="size-2 rounded-full bg-[#f26924]"></span>
                    Portal Operasional Sarana &amp; Prasarana
                </span>

                <h1 class="mt-5 font-['Poppins'] text-3xl font-bold leading-snug tracking-normal text-white sm:text-4xl lg:text-[42px] lg:leading-[1.2]">
                    Pemeliharaan Sarana &amp; Prasarana Kereta Api Terpadu
                </h1>

                <p class="mt-4 text-base leading-relaxed text-slate-200">
                    Sistem pelaporan temuan lapangan, inspeksi rutin berbasis QR Code, dan pemantauan kesiapan armada secara real-time.
                </p>
            </div>

            {{-- Bottom Highlights --}}
            <div class="relative z-10 grid grid-cols-3 gap-6 border-t border-white/15 pt-6 text-sm">
                <div>
                    <p class="font-['Poppins'] text-base font-bold text-white">Inspeksi QR</p>
                    <p class="mt-0.5 text-xs text-slate-300">Pelaporan cepat dari depo &amp; lintas</p>
                </div>
                <div>
                    <p class="font-['Poppins'] text-base font-bold text-white">Kontrol SLA</p>
                    <p class="mt-0.5 text-xs text-slate-300">Eskalasi otomatis tiket kritis</p>
                </div>
                <div>
                    <p class="font-['Poppins'] text-base font-bold text-white">Laporan Resmi</p>
                    <p class="mt-0.5 text-xs text-slate-300">Ekspor rekap Excel &amp; PDF KAI</p>
                </div>
            </div>
        </section>

        {{-- Right Panel: Clean White Login Form --}}
        <section class="flex flex-col justify-between bg-white px-6 py-10 sm:px-12 lg:col-span-5 lg:px-14 lg:py-16">
            <div class="hidden lg:block"></div>

            <div class="mx-auto w-full max-w-sm">
                <div class="h-1 w-12 rounded-full bg-[#f26924]"></div>
                <h2 class="mt-5 font-['Poppins'] text-2xl font-bold text-[#2d2b70]">Masuk ke Aplikasi</h2>
                <p class="mt-1.5 text-sm text-slate-500">Masukkan NIPP dan kata sandi kepegawaian Anda.</p>

                <form method="POST" action="{{ route('login.store') }}" class="mt-8 space-y-5">
                    @csrf

                    <div>
                        <label class="mb-2 block text-xs font-bold uppercase tracking-wider text-[#2d2b70]" for="nipp">NIPP</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                            </span>
                            <input id="nipp" name="nipp" value="{{ old('nipp') }}" inputmode="numeric" autocomplete="username" placeholder="Masukkan NIPP"
                                   class="w-full rounded-lg border border-slate-300 bg-slate-50/70 py-3 pl-10 pr-4 text-sm font-medium text-slate-900 placeholder:text-slate-400 transition focus:border-[#f26924] focus:bg-white focus:outline-none focus:ring-3 focus:ring-[#f26924]/20" required autofocus>
                        </div>
                        @error('nipp') <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="mb-2 block text-xs font-bold uppercase tracking-wider text-[#2d2b70]" for="password">Kata Sandi</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                            </span>
                            <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Masukkan kata sandi"
                                   class="w-full rounded-lg border border-slate-300 bg-slate-50/70 py-3 pl-10 pr-10 text-sm font-medium text-slate-900 placeholder:text-slate-400 transition focus:border-[#f26924] focus:bg-white focus:outline-none focus:ring-3 focus:ring-[#f26924]/20" required>
                            <button type="button" aria-label="Tampilkan kata sandi"
                                    onclick="const p=document.getElementById('password');p.type=p.type==='password'?'text':'password';"
                                    class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 hover:text-[#2d2b70]">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                        @error('password') <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex items-center justify-between">
                        <label class="flex cursor-pointer items-center gap-2 text-xs font-medium text-slate-600 select-none">
                            <input type="checkbox" name="remember" value="1" class="size-4 rounded border-slate-300 text-[#f26924] focus:ring-[#f26924]">
                            Ingat sesi saya
                        </label>
                    </div>

                    <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-lg bg-[#f26924] py-3 font-['Poppins'] text-sm font-semibold text-white shadow-sm transition hover:bg-[#d95311] active:scale-[0.99]">
                        <span>Masuk</span>
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                    </button>
                </form>
            </div>

            <footer class="mt-10 text-center text-xs text-slate-400 lg:text-left">
                &copy; {{ date('Y') }} PT Kereta Api Indonesia (Persero).
            </footer>
        </section>

    </div>
</body>
</html>
