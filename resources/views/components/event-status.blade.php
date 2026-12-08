@props(['event'])

@php
    $info = \App\Support\SlotInfo::event($event, $event->registrations_count ?? 0);
    $state = $info['state'];
    $id = $event->id;
@endphp

<span data-live-event="{{ $id }}" data-live-state="closed" @if ($state !== 'closed') hidden @endif>
    <x-badge tone="red" icon="lock">Registration closed</x-badge>
</span>

<span data-live-event="{{ $id }}" data-live-state="full" @if ($state !== 'full') hidden @endif>
    <x-badge tone="red" icon="warning">Full</x-badge>
</span>

<span data-live-event="{{ $id }}" data-live-state="external" @if ($state !== 'external') hidden @endif>
    <x-badge tone="blue" icon="external">Own form</x-badge>
</span>

<span data-live-event="{{ $id }}" data-live-state="low" @if ($state !== 'low') hidden @endif>
    <x-badge tone="amber" icon="warning">Only <span data-live-event="{{ $id }}" data-live-text="left">{{ $info['left'] }}</span> left</x-badge>
</span>

<span data-live-event="{{ $id }}" data-live-state="open" @if ($state !== 'open') hidden @endif>
    <x-badge tone="green" icon="check"><span data-live-event="{{ $id }}" data-live-text="left">{{ $info['left'] }}</span> slots left</x-badge>
</span>