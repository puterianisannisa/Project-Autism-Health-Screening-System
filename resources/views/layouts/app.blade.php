<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | Autism Early Screening</title>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;700;800&display=swap" rel="stylesheet">
    <link href="{{ asset('css/profile.css') }}" rel="stylesheet">
</head>
<body class="@auth app @else guest @endauth">
    @auth
    <aside>
        <strong>Autism Early Screening Support</strong>
        <span>{{ auth()->user()->role === 'ngo' ? 'NGO / Clinic' : 'Parent' }}</span>
        <a href="{{ route('home') }}">Home</a>
        <a class="active" href="{{ route('profile') }}">Profile</a>
        <form method="post" action="{{ route('logout') }}">
            @csrf
            <button>Log out</button>
        </form>
    </aside>
    @endauth
    <main>
        @if (session('status')) <p class="ok">{{ session('status') }}</p> @endif
        @if ($errors->any()) <p class="error">{{ $errors->first() }}</p> @endif
        @yield('content')
    </main>
</body>
</html>
