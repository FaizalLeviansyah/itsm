<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - ITSM Portal</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('storage/companies/OZhBiZbGGW5cbErTTOVLpXHflaJcfZsM8ycrj1Ev.jpg') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- PWA Meta Tags -->
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <meta name="theme-color" content="#1d4ed8">
    <link rel="apple-touch-icon" href="{{ asset('storage/companies/OZhBiZbGGW5cbErTTOVLpXHflaJcfZsM8ycrj1Ev.jpg') }}">
    <meta name="mobile-web-app-capable" content="yes">

    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function() {
                navigator.serviceWorker.register('/sw.js');
            });
        }
    </script>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; }
        
        /* Animasi Pop-up Loncat Halus */
        @keyframes float-smooth {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-8px); }
        }
        .animate-float-smooth {
            animation: float-smooth 3s ease-in-out infinite;
        }

        /* Desktop Diagonal Split Clip-Path (Proporsional untuk Card Besar) */
        @media (min-width: 1024px) {
            .diagonal-panel {
                clip-path: polygon(0 0, 100% 0, 100% 100%, 30% 100%);
            }
        }

        /* Mobile Soft-Neumorphic & Glass Surface */
        .mobile-soft-bg {
            background: radial-gradient(circle at 15% 15%, #e2ecff 0%, #f1f6ff 45%, #e5eeff 100%);
        }
        .mobile-logo-pod {
            background: linear-gradient(145deg, #ffffff, #e6eefc);
            box-shadow: 12px 12px 28px rgba(29, 78, 216, 0.12), -10px -10px 24px rgba(255, 255, 255, 0.95), inset 0 1px 2px rgba(255,255,255,0.9);
        }
        .mobile-input-pod {
            background: rgba(255, 255, 255, 0.72);
            backdrop-filter: blur(12px);
            box-shadow: 0 8px 20px -4px rgba(30, 58, 138, 0.06), inset 0 1px 2px rgba(255, 255, 255, 0.95);
        }
        .mobile-pill-btn {
            background: linear-gradient(90deg, #2563eb 0%, #1d4ed8 55%, #1e40af 100%);
            box-shadow: 0 14px 28px -6px rgba(29, 78, 216, 0.45), inset 0 1px 1px rgba(255, 255, 255, 0.35);
        }

        /* Desktop Frosted Glass Shards (Efek Kaca Pecah Profesional) */
        .glass-shard {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.72) 0%, rgba(219, 234, 254, 0.35) 50%, rgba(147, 197, 253, 0.18) 100%);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            border: 1px solid rgba(255, 255, 255, 0.85);
            box-shadow: 0 20px 45px -10px rgba(29, 78, 216, 0.12), inset 0 1px 1px rgba(255, 255, 255, 0.9);
        }
        .glass-shard-blue {
            background: linear-gradient(145deg, rgba(59, 130, 246, 0.16) 0%, rgba(29, 78, 216, 0.06) 100%);
            backdrop-filter: blur(22px);
            -webkit-backdrop-filter: blur(22px);
            border: 1px solid rgba(191, 219, 254, 0.75);
            box-shadow: 0 24px 50px -12px rgba(30, 58, 138, 0.14);
        }
    </style>
</head>
<body class="min-h-screen mobile-soft-bg lg:bg-[#eef2f6] flex items-center justify-center relative overflow-x-hidden selection:bg-blue-600 selection:text-white lg:py-8">

    <!-- Global Preloader Splash Screen (TIDAK DIUBAH SAMA SEKALI) -->
    <div id="itsm-preloader" class="fixed inset-0 z-[9999] bg-[#f8fafc] flex flex-col items-center justify-center transition-opacity duration-700">
        <!-- Animasi Cincin & Logo -->
        <div class="relative flex items-center justify-center mb-6">
            <!-- Outer Spinning Ring -->
            <div class="absolute w-36 h-36 border-4 border-transparent border-t-blue-600 border-b-blue-600 rounded-full animate-spin"></div>
            <!-- Inner Spinning Ring (Reverse) -->
            <div class="absolute w-28 h-28 border-4 border-transparent border-l-blue-400 border-r-blue-400 rounded-full animate-[spin_1.5s_reverse_infinite]"></div>
            
            <!-- Logo Amarin -->
            <div class="w-18 h-18 w-20 h-20 bg-white rounded-2xl flex items-center justify-center overflow-hidden shadow-xl z-10 p-2 border border-blue-100">
                <img src="{{ asset('storage/companies/OZhBiZbGGW5cbErTTOVLpXHflaJcfZsM8ycrj1Ev.jpg') }}" alt="Amarin Logo" class="w-full h-full object-contain">
            </div>
        </div>
        
        <!-- Kontainer Teks dengan Efek Loncat (Slide Up) & Bold Besar -->
        <div class="text-center px-6 max-w-lg">
            <h2 class="text-4xl font-black text-gray-900 tracking-wider mb-2 animate-[slideUp_0.6s_cubic-bezier(0.16,1,0.3,1)_0.2s_both]">
                ITSM PORTAL
            </h2>
            <p class="text-xs font-extrabold text-blue-600 tracking-[0.25em] uppercase mb-4 animate-[slideUp_0.6s_cubic-bezier(0.16,1,0.3,1)_0.7s_both]">
                Information Technology Service Management
            </p>
            <div class="space-y-1.5 overflow-hidden">
                <p class="text-sm font-bold text-gray-800 tracking-wide animate-[slideUp_0.6s_cubic-bezier(0.16,1,0.3,1)_1.3s_both]">
                    &ldquo;Optimization of Armad's Digital Services and Infrastructure&rdquo;
                </p>
                <p class="text-xs font-bold text-blue-700 tracking-wide animate-[slideUp_0.6s_cubic-bezier(0.16,1,0.3,1)_1.9s_both]">
                    Responsive, Solution-Oriented, and Dedicated Around the Clock.
                </p>
            </div>
        </div>
    </div>

    <!-- Script Penghilang Preloader di Halaman Login (TIDAK DIUBAH) -->
    <script>
        window.addEventListener('load', function() {
            const preloader = document.getElementById('itsm-preloader');
            if (preloader) {
                setTimeout(() => {
                    preloader.style.opacity = '0';
                    setTimeout(() => {
                        preloader.style.display = 'none';
                    }, 300);
                }, 500);
            }
        });
    </script>

    <!-- Dekorasi Ornamen Lingkaran 3D Soft Blue Khusus Tampilan Mobile (< 1024px) -->
    <div class="lg:hidden pointer-events-none fixed inset-0 overflow-hidden z-0">
        <!-- Lengkungan Kiri Atas -->
        <div class="absolute -top-24 -left-24 w-72 h-72 rounded-full border-[14px] border-blue-200/70 bg-gradient-to-br from-white/80 to-blue-100/40 shadow-inner"></div>
        <!-- Bola Soft Blue Kanan Tengah -->
        <div class="absolute top-[26%] -right-12 w-32 h-32 rounded-full bg-gradient-to-br from-blue-100 to-blue-300/60 shadow-[0_12px_30px_rgba(37,99,235,0.18)] border border-white/80"></div>
        <!-- Lengkungan Kiri Bawah -->
        <div class="absolute -bottom-28 -left-20 w-64 h-64 rounded-full border-[10px] border-blue-200/60 bg-gradient-to-tr from-blue-100/50 to-white/70"></div>
        <!-- Lengkungan Kanan Bawah -->
        <div class="absolute -bottom-24 -right-16 w-60 h-60 rounded-full border-[8px] border-white/90 bg-gradient-to-tl from-blue-200/50 to-slate-100/80 shadow-lg"></div>
    </div>

    <!-- Dekorasi Background Desktop: Frosted Blue Glass Shards & Ambient Blur -->
    <div class="hidden lg:block pointer-events-none fixed inset-0 overflow-hidden z-0 bg-gradient-to-br from-[#e8f0fe] via-[#f1f5fb] to-[#dbeafe]">
        <!-- Soft Ambient Blue Glow Orbs -->
        <div class="absolute -top-32 -left-24 w-[520px] h-[520px] bg-blue-400/25 rounded-full blur-[110px]"></div>
        <div class="absolute top-[15%] right-[-8%] w-[560px] h-[560px] bg-indigo-500/20 rounded-full blur-[120px]"></div>
        <div class="absolute -bottom-36 left-[28%] w-[480px] h-[480px] bg-sky-400/25 rounded-full blur-[100px]"></div>

        <!-- Patahan Kaca 1: Sudut Kiri Atas -->
        <div class="glass-shard absolute -top-12 left-[4%] w-72 h-72"
             style="clip-path: polygon(18% 0%, 100% 12%, 78% 92%, 0% 68%);"></div>

        <!-- Patahan Kaca 2: Lapisan Prisma Kiri Tengah -->
        <div class="glass-shard-blue absolute top-[34%] -left-10 w-64 h-80"
             style="clip-path: polygon(0% 15%, 88% 0%, 100% 74%, 22% 100%);"></div>

        <!-- Patahan Kaca 3: Sudut Kiri Bawah -->
        <div class="glass-shard absolute -bottom-14 left-[12%] w-80 h-64"
             style="clip-path: polygon(25% 10%, 95% 28%, 72% 100%, 0% 85%);"></div>

        <!-- Patahan Kaca 4: Sudut Kanan Atas -->
        <div class="glass-shard-blue absolute -top-10 right-[6%] w-80 h-72"
             style="clip-path: polygon(12% 0%, 100% 18%, 85% 95%, 0% 65%);"></div>

        <!-- Patahan Kaca 5: Sudut Kanan Bawah -->
        <div class="glass-shard absolute -bottom-16 right-[3%] w-96 h-72"
             style="clip-path: polygon(28% 8%, 100% 25%, 82% 100%, 0% 82%);"></div>

        <!-- Garis Cahaya Halus (Refraksi Sisi Kaca) -->
        <svg class="absolute inset-0 w-full h-full opacity-40" viewBox="0 0 1440 900" preserveAspectRatio="none">
            <line x1="0" y1="210" x2="420" y2="0" stroke="white" stroke-width="1.5" />
            <line x1="1080" y1="900" x2="1440" y2="540" stroke="#93c5fd" stroke-width="1.5" />
            <line x1="180" y1="900" x2="520" y2="620" stroke="white" stroke-width="1" />
        </svg>
    </div>

    <!-- MAIN CONTAINER: Mobile Full-Screen Soft UI | Desktop Wide & Tall Elevated Split-Diagonal Card -->
    <div class="relative z-10 w-full max-w-[440px] lg:w-[92vw] lg:max-w-[1320px] lg:min-h-[740px] xl:min-h-[780px] lg:mx-8 lg:bg-white lg:rounded-[32px] lg:shadow-[0_28px_80px_-15px_rgba(15,23,42,0.18)] lg:border lg:border-white overflow-hidden flex flex-col lg:flex-row">

        <!-- ============================================================== -->
        <!-- DESKTOP RIGHT PANEL (Diagonal Blue Geometric Banner)           -->
        <!-- ============================================================== -->
        <div class="hidden lg:flex lg:w-[58%] lg:absolute lg:inset-y-0 lg:right-0 diagonal-panel bg-gradient-to-br from-blue-600 via-blue-700 to-indigo-900 text-white flex-col justify-between p-14 xl:p-16 pl-40 xl:pl-52 overflow-hidden select-none">
            
            <!-- Low-Poly Geometric Facets Overlay -->
            <svg class="absolute inset-0 w-full h-full opacity-20 pointer-events-none" viewBox="0 0 600 600" preserveAspectRatio="none">
                <polygon points="150,0 400,0 280,180" fill="#ffffff" fill-opacity="0.25"/>
                <polygon points="400,0 600,0 600,220 280,180" fill="#93c5fd" fill-opacity="0.2"/>
                <polygon points="280,180 600,220 450,410" fill="#1e3a8a" fill-opacity="0.35"/>
                <polygon points="150,0 280,180 180,360" fill="#60a5fa" fill-opacity="0.2"/>
                <polygon points="280,180 450,410 220,520 180,360" fill="#ffffff" fill-opacity="0.12"/>
                <polygon points="450,410 600,220 600,600 380,600" fill="#172554" fill-opacity="0.35"/>
                <polygon points="220,520 450,410 380,600 240,600" fill="#3b82f6" fill-opacity="0.25"/>
            </svg>

            <!-- Ambient Glow -->
            <div class="absolute -top-20 -right-20 w-80 h-80 bg-blue-400/20 rounded-full blur-3xl"></div>
            <div class="absolute bottom-12 left-32 w-72 h-72 bg-indigo-950/40 rounded-full blur-2xl"></div>

            <!-- Top Brand Header (Kanan Atas) -->
            <div class="relative z-10 flex items-center justify-end gap-4 text-right">
                <div>
                    <h3 class="text-lg xl:text-xl font-bold text-white leading-tight tracking-tight">Amarin Ship Management</h3>
                    <p class="text-xs text-blue-200 font-medium tracking-wide mt-0.5">By IT Department</p>
                </div>
                <div class="w-14 h-14 rounded-2xl bg-white p-2 flex items-center justify-center shadow-lg border border-white/30 flex-shrink-0">
                    <img src="{{ asset('storage/companies/OZhBiZbGGW5cbErTTOVLpXHflaJcfZsM8ycrj1Ev.jpg') }}" alt="Amarin Logo" class="w-full h-full object-contain rounded-lg">
                </div>
            </div>

            <!-- Middle Hero Text -->
            <div class="relative z-10 text-right my-auto pl-8">
                <h1 class="text-4xl xl:text-[42px] font-extrabold text-white leading-[1.15] tracking-tight mb-5 drop-shadow-sm">
                    IT Service<br>Management Portal
                </h1>
                <p class="text-sm xl:text-[15px] text-blue-100/95 leading-relaxed font-normal max-w-md ml-auto">
                    One platform to manage IT services, support tickets, and assets professionally and measurably. Secure, intelligent, and seamlessly connected.
                </p>
            </div>

            <!-- Bottom R.E.S.P.E.C.T Badges (Kanan Bawah) -->
            <div class="relative z-10 flex flex-col items-end">
                <div class="flex gap-2 mb-3">
                    <span class="w-8 h-8 flex items-center justify-center rounded-lg bg-white/15 border border-white/25 font-bold text-xs text-white backdrop-blur-sm">R</span>
                    <span class="w-8 h-8 flex items-center justify-center rounded-lg bg-white/15 border border-white/25 font-bold text-xs text-white backdrop-blur-sm">E</span>
                    <span class="w-8 h-8 flex items-center justify-center rounded-lg bg-white/15 border border-white/25 font-bold text-xs text-white backdrop-blur-sm">S</span>
                    <span class="w-8 h-8 flex items-center justify-center rounded-lg bg-white/15 border border-white/25 font-bold text-xs text-white backdrop-blur-sm">P</span>
                    <span class="w-8 h-8 flex items-center justify-center rounded-lg bg-white/15 border border-white/25 font-bold text-xs text-white backdrop-blur-sm">E</span>
                    <span class="w-8 h-8 flex items-center justify-center rounded-lg bg-white/15 border border-white/25 font-bold text-xs text-white backdrop-blur-sm">C</span>
                    <span class="w-8 h-8 flex items-center justify-center rounded-lg bg-white/15 border border-white/25 font-bold text-xs text-white backdrop-blur-sm">T</span>
                </div>
                <p class="text-[10.5px] text-blue-200/85 font-semibold tracking-[0.18em] uppercase text-right">
                    Responsible &bull; Ethic &bull; Safety &bull; <br> People &bull; Environment &bull; Care &bull; Trust
                </p>
            </div>
        </div>

        <!-- ============================================================== -->
        <!-- FORM AREA: Mobile Center Soft-Card | Desktop Left White Form   -->
        <!-- ============================================================== -->
        <div class="w-full lg:w-[49%] relative z-20 px-6 py-10 sm:px-10 lg:px-16 xl:px-20 lg:py-16 flex flex-col justify-center">
            
            <!-- MOBILE HEADER: Logo Pod Neumorphic + Title -->
            <div class="lg:hidden flex flex-col items-center text-center mb-8">
                <div class="w-28 h-28 rounded-[30px] mobile-logo-pod p-4 flex items-center justify-center mb-6 border border-white">
                    <img src="{{ asset('storage/companies/OZhBiZbGGW5cbErTTOVLpXHflaJcfZsM8ycrj1Ev.jpg') }}" alt="Amarin Ship Management" class="w-full h-full object-contain rounded-xl">
                </div>
                <h1 class="text-[26px] font-extrabold text-slate-900 tracking-tight leading-tight">
                    ITSM Portal
                </h1>
                <p class="text-[13px] font-medium text-slate-500 tracking-[0.14em] mt-1.5">
                    Sign in to continue
                </p>
            </div>

            <!-- DESKTOP HEADER: Clean Left-Aligned Login Title -->
            <div class="hidden lg:block mb-9">
                <h2 class="text-[38px] font-extrabold text-slate-900 tracking-tight leading-none mb-3">Login</h2>
                <p class="text-sm text-slate-500 font-medium">
                    Sign in with your <span class="text-blue-600 font-semibold">Amarin Ship Management</span> account.
                </p>
            </div>

            <!-- Error Alert (Backend Validation Laravel) -->
            @if($errors->any())
            <div class="mb-6 bg-red-50/90 backdrop-blur-sm border border-red-200 text-red-700 px-4 py-3.5 rounded-2xl lg:rounded-xl text-xs font-medium flex items-center gap-2.5 shadow-sm">
                <i class="fas fa-exclamation-circle text-red-500 text-sm flex-shrink-0"></i>
                <span>{{ $errors->first() }}</span>
            </div>
            @endif

            <!-- Form Login dengan Pemicu Fresh Login -->
            <form id="login-form" method="POST" action="{{ route('login') }}">
                @csrf
                <div class="space-y-4 lg:space-y-5">
                    
                    <!-- Email Input -->
                    <div>
                        <label for="email" class="sr-only">Email</label>
                        <div class="relative">
                            <i class="far fa-user lg:fas lg:fa-envelope absolute left-4 lg:left-5 top-1/2 -translate-y-1/2 text-slate-400 text-base"></i>
                            <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus
                                class="w-full pl-12 lg:pl-13 pr-4 py-3.5 lg:py-4 mobile-input-pod lg:bg-slate-50/70 border border-white/80 lg:border-gray-200 rounded-2xl lg:rounded-xl text-sm lg:text-[15px] text-slate-800 placeholder-slate-400 focus:outline-none focus:bg-white focus:ring-2 focus:ring-blue-500/25 focus:border-blue-500 transition"
                                placeholder="email@amarinshipmgmt.com">
                        </div>
                    </div>

                    <!-- Password Input -->
                    <div>
                        <label for="password" class="sr-only">Password</label>
                        <div class="relative">
                            <i class="fas fa-lock absolute left-4 lg:left-5 top-1/2 -translate-y-1/2 text-slate-400 text-base"></i>
                            <input type="password" id="password" name="password" required
                                class="w-full pl-12 lg:pl-13 pr-12 py-3.5 lg:py-4 mobile-input-pod lg:bg-slate-50/70 border border-white/80 lg:border-gray-200 rounded-2xl lg:rounded-xl text-sm lg:text-[15px] text-slate-800 placeholder-slate-400 focus:outline-none focus:bg-white focus:ring-2 focus:ring-blue-500/25 focus:border-blue-500 transition"
                                placeholder="Password">
                            <button type="button" onclick="togglePassword()" class="absolute right-4 lg:right-5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-blue-600 transition">
                                <i class="far fa-eye-slash text-base" id="eye-icon"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Remember Me Row -->
                    <div class="flex items-center justify-between pt-1 px-1 lg:px-0">
                        <label class="flex items-center gap-2.5 cursor-pointer select-none">
                            <input type="checkbox" name="remember" class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500 cursor-pointer">
                            <span class="text-xs lg:text-sm font-medium text-slate-600">Remember Me</span>
                        </label>
                        <!-- <span class="text-[11px] lg:text-xs text-slate-400 font-medium">IT Support Desk</span> -->
                    </div>

                    <!-- Submit Button (Centered di Desktop, Full Width di Mobile) -->
                    <div class="pt-3 flex justify-center">
                        <button type="submit" class="w-full lg:w-64 mobile-pill-btn lg:bg-blue-600 lg:hover:bg-blue-700 text-white font-bold py-3.5 lg:py-3.5 px-8 rounded-full transition-all duration-200 text-sm tracking-wide flex items-center justify-center relative group active:scale-[0.98] shadow-lg shadow-blue-600/25">
                            <span class="lg:uppercase lg:tracking-wider lg:text-xs">Login</span>
                            <!-- Lingkaran Panah Kanan di Mobile -->
                            <span class="lg:hidden absolute right-2.5 w-9 h-9 rounded-full bg-white/20 flex items-center justify-center group-hover:translate-x-0.5 transition-transform">
                                <i class="fas fa-arrow-right text-xs text-white"></i>
                            </span>
                        </button>
                    </div>
                </div>
            </form>

            <!-- Divider & Motto Footer -->
            <div class="mt-9 lg:mt-12">
                <div class="flex items-center gap-3 mb-4">
                    <div class="h-px flex-1 bg-slate-300/70 lg:bg-gray-200"></div>
                    <span class="text-[10px] lg:text-[11px] font-bold text-slate-400 tracking-[0.2em] uppercase">Amarin IT Service</span>
                    <div class="h-px flex-1 bg-slate-300/70 lg:bg-gray-200"></div>
                </div>

                <!-- Mobile Motto R.E.S.P.E.C.T Ringkas -->
                <p class="lg:hidden text-center text-[10px] font-semibold text-slate-500 tracking-[0.18em] uppercase mb-3">
                    Responsible &bull; Safety &bull; Care &bull; Trust
                </p>

                <p class="text-center lg:text-center text-[11px] lg:text-xs text-slate-400 font-medium">
                    &copy; {{ date('Y') }} Amarin Ship Management &mdash; IT Department
                </p>
            </div>
        </div>
    </div>

    <!-- PWA Install Prompt Custom Pop-up Card (TIDAK DIUBAH) -->
    <div id="pwa-install-popup-login" style="display: none;" class="fixed top-5 left-1/2 -translate-x-1/2 lg:top-8 lg:right-8 lg:left-auto lg:translate-x-0 z-[100] w-[92vw] max-w-sm">
        <div class="animate-float-smooth bg-white rounded-2xl shadow-2xl border border-gray-100 p-4 flex items-center gap-4 relative overflow-hidden">
            <div class="absolute top-0 left-0 w-1.5 h-full bg-blue-600"></div>
            
            <div class="w-12 h-12 flex-shrink-0 bg-blue-50 rounded-xl flex items-center justify-center p-2 border border-blue-100">
                <img src="{{ asset('storage/companies/OZhBiZbGGW5cbErTTOVLpXHflaJcfZsM8ycrj1Ev.jpg') }}" alt="Amarin Logo" class="w-full h-full object-contain rounded">
            </div>
            <div class="flex-1">
                <h4 class="text-[13px] font-bold text-gray-900 leading-tight">Install the ITSM App</h4>
                <p class="text-[11px] text-gray-500 mt-1 leading-snug">Enjoy a faster experience and direct access from your device's home screen.</p>
            </div>
            <div class="flex flex-col gap-2">
                <button id="btn-install-login" class="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-lg transition-colors shadow-md shadow-blue-500/30">
                    Install Now
                </button>
                <button id="btn-close-login" class="px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-600 text-[11px] font-medium rounded-lg transition-colors">
                    Later
                </button>
            </div>
        </div>
    </div>

    <script>
        function togglePassword() {
            const input = document.getElementById('password');
            const icon = document.getElementById('eye-icon');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye-slash', 'fa-eye');
                icon.classList.add('fa-eye');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye', 'fa-eye-slash');
                icon.classList.add('fa-eye-slash');
            }
        }

        // Tangkap saat form login disubmit untuk memicu preloader penuh 4 detik di dashboard
        const loginForm = document.getElementById('login-form');
        if (loginForm) {
            loginForm.addEventListener('submit', function() {
                sessionStorage.setItem('itsm_fresh_login', 'true');
                sessionStorage.removeItem('itsm_preloaded');
            });
        }

        // PWA Install Prompt Listener dengan Custom Animasi Card
        let deferredPromptLogin;
        const pwaPopupLogin = document.getElementById('pwa-install-popup-login');
        const btnInstallLogin = document.getElementById('btn-install-login');
        const btnCloseLogin = document.getElementById('btn-close-login');

        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            deferredPromptLogin = e;
            if (pwaPopupLogin) {
                pwaPopupLogin.style.display = 'block';
            }
        });

        if (btnInstallLogin) {
            btnInstallLogin.addEventListener('click', async () => {
                if (!deferredPromptLogin) return;
                deferredPromptLogin.prompt();
                const { outcome } = await deferredPromptLogin.userChoice;
                if (outcome === 'accepted') {
                    console.log('PWA berhasil diinstal dari halaman Login');
                }
                deferredPromptLogin = null;
                pwaPopupLogin.style.display = 'none';
            });
        }

        if (btnCloseLogin) {
            btnCloseLogin.addEventListener('click', () => {
                pwaPopupLogin.style.display = 'none';
            });
        }
    </script>
</body>
</html>