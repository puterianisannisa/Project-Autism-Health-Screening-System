@props(['destination' => null, 'label' => null, 'step' => null])
@php($selected = request()->attributes->get('familyChild'))
@auth
    @if($selected)
        <div class="family-bar no-print">
            <div class="family-identity">
                <svg aria-hidden="true"><use href="{{ asset('navigator-assets/icons.svg') }}#child"/></svg>
                <div><strong>{{ $selected->child_name }}</strong><small>{{ $selected->ageLabel() }}</small></div>
            </div>
            <x-child-picker />
            <div class="family-links">
                @unless(request()->routeIs('notifications'))
                    <a class="family-bell" href="{{ route('notifications') }}">Notifications</a>
                @endunless
                @if($destination && $destination !== 'home')
                    <a href="{{ route('home') }}">Dashboard</a>
                @endif
                @if($destination)
                    <a class="family-next" href="{{ route($destination) }}">{{ $label }} →</a>
                @endif
            </div>
        </div>
    @endif
@endauth
