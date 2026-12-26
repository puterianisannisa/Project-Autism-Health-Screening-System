<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin dashboard · AESSS</title>
    <link rel="stylesheet" href="{{ asset('css/aesss.css') }}">
</head>
<body data-space="admin">
<header>
    <strong><svg viewBox="0 0 40 32" width="36" height="30" aria-hidden="true"><path fill="#ffcf68" d="M7 21a13 13 0 0 1 26 0Q18 16 7 21"/><path d="M2 25Q10 21 20 25T38 25M6 30Q12 27 20 30" fill="none" stroke="#9ae0c5" stroke-width="2.4" stroke-linecap="round"/></svg>AESSS</strong>
    <span>Admin portal</span>
    <time>{{ now('Asia/Kuala_Lumpur')->format('l, j F Y') }}</time>
</header>
<div class="portal">
    <div class="rail">
        <nav aria-label="Admin tools">
            <a href="{{ route('home') }}" aria-current="page">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z"/></svg>
                Dashboard
            </a>
            @foreach([
                ['Children', 'Select a child to monitor', 'Choose a child assigned to your organisation to follow their progress.', 'M15 8a4 4 0 1 1-8 0 4 4 0 1 1 8 0M3 21v-2a6 5 0 0 1 6-5h4a6 5 0 0 1 6 5v2M18 5q6 3 0 6M20 14q3 2 3 5'],
                ['Screening questions', 'Edit questions', 'Review and edit the questions shown to parents during screening.', 'M8 4H4v17h16V4h-4M8 2h8v5H8zM8 12h8M8 16h5'],
                ['Reports', 'View reports', 'Review screening results, journal entries and routine progress for a selected child.', 'M3 3v18h18M8 16v-5M13 16V5M18 16V8'],
                ['Navigator feedback', 'Give feedback', 'Send observations and appointment recommendations to parents through Smart Next Step Navigator.', 'M3 4h18v13H9l-6 4zM8 9h8M8 13h5'],
                ['Routine activities', 'Manage activities', 'Add or delete activities in the routine library used by parents.', 'M3 5h18v16H3zM7 3v4M17 3v4M3 10h18M8 15l3 3 5-5'],
            ] as [$name, $title, $description, $path])
                <button type="button" data-preview="tool-{{ $loop->index }}" aria-haspopup="dialog">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path id="icon-{{ Str::slug($name) }}" d="{{ $path }}"/></svg>{{ $name }}
                </button>
                <dialog id="tool-{{ $loop->index }}" aria-labelledby="heading-{{ $loop->index }}">
                    <small>Feature preview</small>
                    <h2 id="heading-{{ $loop->index }}">{{ $title }}</h2>
                    <p>{{ $description }}</p>
                    <p>This tool is not available yet.</p>
                    <form method="dialog"><button>Close</button></form>
                </dialog>
            @endforeach
        </nav>
        <div class="account">
            <strong>{{ $user->name }}</strong>
            <span>{{ $user->department }}</span>
            <a href="{{ route('profile') }}">My profile</a>
            <form method="post" action="{{ route('logout') }}">@csrf<button>Log out</button></form>
        </div>
    </div>
    <main>
        <div class="admin-intro">
            <div>
                <h1>Admin dashboard</h1>
                <p>Welcome back, {{ $user->name }}.</p>
            </div>
            <span class="sample-label">Sample data</span>
        </div>
        <div class="section-title"><h2>System overview</h2></div>
        <div class="metrics">
            @foreach([
                ['Children monitored', 24, '6 added this month', 'children'],
                ['Completed screenings', 18, 'This month', 'screening-questions'],
                ['Feedback requests', 3, 'Awaiting a reply', 'navigator-feedback'],
            ] as [$label, $count, $note, $icon])
                <section>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><use href="#icon-{{ $icon }}"/></svg>
                    {{ $label }}<strong>{{ $count }}</strong><span>{{ $note }}</span>
                </section>
            @endforeach
        </div>
        <div class="section-title"><h2>Review queue</h2></div>
        <ul class="review-list">
            @foreach([
                ['Reports', 'Screening report ready', 'A new report is available for review.', 'For review'],
                ['Navigator feedback', 'Parent requested feedback', 'A parent shared a journal summary and asked about an appointment.', 'Reply needed'],
                ['Routine activities', 'New activity suggestion', 'Review “Pack a school bag” for the routine library.', 'For review'],
            ] as [$category, $title, $detail, $status])
                <li>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><use href="#icon-{{ Str::slug($category) }}"/></svg>
                    <div><strong>{{ $title }}</strong><p>{{ $detail }}</p></div>
                    <span @class(['pending' => $status === 'Reply needed'])>{{ $status }}</span>
                </li>
            @endforeach
        </ul>
        <p class="hint">Select a tool to preview its purpose. No family records are connected.</p>
    </main>
</div>
<script>
    document.querySelectorAll('[data-preview]').forEach(button => {
        button.addEventListener('click', () => document.getElementById(button.dataset.preview).showModal());
    });
</script>
</body>
</html>
