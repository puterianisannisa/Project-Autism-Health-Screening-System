@props(['step', 'destination', 'label'])
@if(app()->environment('local', 'testing'))
    <div class="presentation-step">
        <span>Demo &middot; {{ $step }} of 6</span>
        <a href="{{ route($destination) }}">{{ $label }} <span aria-hidden="true">→</span></a>
    </div>
    <style>
        .presentation-step {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 10px 14px;
            margin: 0 0 18px;
            background: #e5f5eb;
            border: 1px solid #bbddca;
            border-radius: 14px;
            color: #195244;
            font: 600 14px/1.4 system-ui, sans-serif;
        }
        .presentation-step a {
            background: #08654e;
            color: white;
            padding: 10px 16px;
            border-radius: 10px;
            text-decoration: none;
        }
        .presentation-step a:hover, .presentation-step a:focus-visible {
            background: #104539;
            text-decoration: underline;
        }
        @media print { .presentation-step { display: none } }
    </style>
@endif
