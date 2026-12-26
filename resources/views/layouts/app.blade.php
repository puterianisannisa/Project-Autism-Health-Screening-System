<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · AESSS</title>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;700;800&display=swap" rel="stylesheet">
    <link href="{{ asset('css/profile.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/aesss.css') }}">
</head>
<body data-space="profile" class="@auth app @else guest @endauth">
    @auth
    <aside>
        <strong><svg class="family-sun" aria-hidden="true"><use href="{{ asset('family-icons.svg') }}#sun"/></svg>AESSS</strong>
        <span>{{ auth()->user()->role === 'ngo' ? 'NGO / Clinic' : 'Parent' }}</span>
        <a href="{{ route('home') }}">Dashboard</a>
        <a @if(request()->routeIs('profile')) class="active" aria-current="page" @endif href="{{ route('profile') }}">{{ auth()->user()->role === 'parent' ? 'Family profile' : 'Profile' }}</a>
        @if(auth()->user()->role === 'parent')
            <a href="{{ route('profile') }}#children">Child profiles</a>
            @if(session('child_id'))
                <a class="family-bell" href="{{ route('notifications') }}">Notifications</a>
            @endif
        @endif
        <form method="post" action="{{ route('logout') }}">
            @csrf
            <button>Log out</button>
        </form>
    </aside>
    @endauth
    <main>
        @guest
            <header class="family-brand">
                <strong>
                    <svg aria-hidden="true" viewBox="0 0 72 48" width="64" height="44">
                        <path fill="#ffc523" d="M14 32a22 22 0 0 1 44 4Q30 28 14 32"/>
                        <g fill="none" stroke-width="3" stroke-linecap="round">
                            <path stroke="#ffbc09" d="M36 2v7M19 6l4 6M53 6l-4 6M7 17l6 4M65 17l-6 4"/>
                            <path stroke="#059784" d="M3 38c23-12 44 9 66-2M12 44c10-4 20-1 29 1"/>
                        </g>
                    </svg>
                    AESSS
                </strong>
                Autism Screening Support System
            </header>
        @endguest
        @if (session('status')) <p class="ok">{{ session('status') }}</p> @endif
        @if ($errors->any()) <p class="error">{{ $errors->first() }}</p> @endif
        @yield('content')
    </main>
    @guest
        <script>
            document.querySelectorAll('.password-field').forEach(field => {
                const input = field.querySelector('input');
                const toggle = field.querySelector('button');
                toggle.hidden = false;
                toggle.addEventListener('click', () => {
                    const reveal = input.type === 'password';
                    input.type = reveal ? 'text' : 'password';
                    toggle.setAttribute('aria-pressed', String(reveal));
                });
            });
        </script>
    @endguest
</body>
</html>
