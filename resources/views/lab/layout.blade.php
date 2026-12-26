<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'AESSS') — M-CHAT-R Screening</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        forest: {
                            900: '#0b3b36',
                            800: '#0f4c44',
                            700: '#165e54',
                        },
                        sage: {
                            50:  '#f4f9f7',
                            100: '#e6f2ed',
                            200: '#cce3da',
                            600: '#1f7a6d',
                        },
                        sun: {
                            100: '#fef7dc',
                            300: '#f7dc7c',
                            500: '#e5b82e',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        body {
            background-color: #f4f9f7;
            color: #102a27;
        }
    </style>
    <link rel="stylesheet" href="{{ asset('css/aesss.css') }}">
</head>
<body data-space="screening" class="min-h-screen flex flex-col lg:flex-row antialiased">

    {{-- Sidebar Kiri --}}
    <aside class="w-full lg:w-64 bg-forest-800 text-white flex flex-col justify-between shrink-0">
        <div>
            {{-- Jenama / Modul --}}
            <div class="px-6 py-5 border-b border-forest-700 flex items-center gap-3">
                <div class="w-9 h-9 rounded-full bg-sun-300 text-forest-900 font-bold flex items-center justify-center text-sm shadow-sm">
                    A
                </div>
                <div>
                    <div class="font-bold tracking-tight text-base leading-tight">AESSS</div>
                    <div class="text-[11px] uppercase tracking-wider text-sage-200">Screening</div>
                </div>
            </div>

            {{-- Navigasi --}}
            <nav class="flex flex-wrap lg:block px-3 py-2 lg:p-4 lg:space-y-1.5 text-sm">
                <a href="{{ url('/screening') }}" @if(request()->routeIs('screening.index')) aria-current="page" @endif
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->is('screening') ? 'bg-forest-700 text-sun-300 shadow-sm' : 'text-sage-100 hover:bg-forest-700/70' }}">
                    <span class="w-2 h-2 rounded-full {{ request()->is('screening') ? 'bg-sun-300' : 'bg-sage-200/50' }}"></span>
                    <span>Screening History</span>
                </a>

                <a href="{{ url('/screening/create') }}" @if(request()->routeIs('screening.create')) aria-current="page" @endif
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->is('screening/create') ? 'bg-forest-700 text-sun-300 shadow-sm' : 'text-sage-100 hover:bg-forest-700/70' }}">
                    <span class="w-2 h-2 rounded-full {{ request()->is('screening/create') ? 'bg-sun-300' : 'bg-sage-200/50' }}"></span>
                    <span>Screening Session</span>
                </a>
            </nav>
        </div>

        {{-- Nota Bawah Sidebar --}}
        <div class="hidden lg:block p-4 m-4 rounded-2xl bg-forest-900/70 border border-forest-700/80 text-xs text-sage-200">
            <div class="font-semibold text-sun-300 mb-1">M-CHAT-R Guide</div>
            <p class="leading-relaxed text-sage-100/80">
                Answer 20 questions about everyday behaviour. You can save a draft and finish later.
            </p>
        </div>
    </aside>

    {{-- Kawasan Utama --}}
    <div class="flex-1 flex flex-col min-w-0">

        {{-- Kandungan Halaman --}}
        <main class="flex-1 p-6 max-w-6xl w-full mx-auto">
            @if(session('success'))
                <div class="mb-5 rounded-2xl bg-sage-100 border border-sage-200 px-4 py-3 text-sm text-forest-900 font-medium">
                    {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="mb-5 rounded-2xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700">
                    <div class="font-semibold mb-1">Please review the following:</div>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <x-demo-step step="3" destination="reporting.index" label="Reports & Analytics" />
            @yield('content')
        </main>
    </div>

    @stack('scripts')
</body>
</html>
