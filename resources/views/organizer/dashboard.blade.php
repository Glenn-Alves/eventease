@php
    $cards = [
        ['My events', 'events', $totalEvents],
        ['Upcoming events', 'upcoming', $upcomingCount],
        ['Total registrations', 'registrations', $totalRegistrations],
        ['Checked in', 'checkedIn', $checkedIn],
        ['Slots left (upcoming)', 'slotsLeft', $slotsLeft],
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center gap-3">
            <h2 class="font-semibold text-xl text-gray-800">Organizer Dashboard</h2>
            <a href="{{ route('organizer.events.create') }}" class="px-4 py-2 bg-gray-800 text-white text-sm rounded-md">New Event</a>
        </div>
    </x-slot>

    <div class="py-6 sm:py-12 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6"
         data-live-dashboard="{{ route('organizer.dashboard.live') }}">

        <div class="flex items-center justify-between gap-3">
            <p class="hidden text-gray-700 sm:block">Welcome back, {{ auth()->user()->name }}.</p>
            <x-live-dot class="ms-auto" />
        </div>

        {{-- Numbers --}}
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-5">
            @foreach ($cards as [$label, $key, $value])
                <div class="rounded bg-white p-4 shadow sm:p-5 {{ $loop->last ? 'col-span-2 sm:col-span-1' : '' }}">
                    <p class="text-xs text-gray-700 sm:text-sm">{{ $label }}</p>
                    <p class="text-2xl font-bold sm:text-3xl" data-live-total="{{ $key }}">{{ $value }}</p>
                </div>
            @endforeach
        </div>

        <div class="grid gap-6 lg:grid-cols-2">

            {{-- Upcoming events --}}
            <div class="bg-white p-6 rounded shadow">
                <div class="flex justify-between items-center">
                    <h3 class="font-semibold text-lg">Upcoming events</h3>
                    <a href="{{ route('organizer.events.index') }}" class="text-sm underline text-gray-700">See all</a>
                </div>

                <div class="mt-4 space-y-4">
                    @forelse ($nextEvents as $event)
                        @php
                            $percent = $event->total_slots > 0
                                ? min(100, (int) round($event->registrations_count / $event->total_slots * 100))
                                : 0;
                        @endphp

                        <div>
                            <div class="flex justify-between gap-3">
                                <a href="{{ route('organizer.events.show', $event) }}" class="font-medium hover:underline">{{ $event->title }}</a>
                                <span class="text-sm text-gray-700 whitespace-nowrap">{{ $event->event_date->format('M d, Y') }}</span>
                            </div>

                            @if ($event->registration_mode === 'external')
                                <p class="text-xs text-gray-700 mt-1">Uses an external form</p>
                            @else
                                <div class="flex justify-between text-xs text-gray-700 mt-1">
                                    <span><span data-live-event="{{ $event->id }}" data-live-text="taken">{{ $event->registrations_count }}</span> of {{ $event->total_slots }} registered</span>
                                    <span><span data-live-event="{{ $event->id }}" data-live-text="percent">{{ $percent }}</span>%</span>
                                </div>
                                <div class="mt-1 h-2 bg-gray-200 rounded" role="progressbar"
                                     aria-label="Registered participants of {{ $event->title }}"
                                     aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100"
                                     data-live-event="{{ $event->id }}" data-live-progress>
                                    <div class="h-2 bg-gray-800 rounded transition-[width] duration-500" style="width: {{ $percent }}%"
                                         data-live-event="{{ $event->id }}" data-live-bar></div>
                                </div>
                            @endif
                        </div>
                    @empty
                        <p class="text-sm text-gray-700">
                            No upcoming events.
                            <a href="{{ route('organizer.events.create') }}" class="underline">Create one</a>.
                        </p>
                    @endforelse
                </div>
            </div>

            {{-- Recent registrations --}}
            <div class="bg-white p-6 rounded shadow">
                <h3 class="font-semibold text-lg">Recent registrations</h3>

                <div class="mt-4 divide-y" data-live-recent data-live-ids="{{ $recent->pluck('id')->join(',') }}">
                    @forelse ($recent as $registration)
                        <div class="py-3 flex justify-between gap-3 text-sm">
                            <div>
                                <p class="font-medium">{{ $registration->user->name }}</p>
                                <p class="text-gray-700">
                                    {{ $registration->event->title }}
                                    @if ($registration->category)
                                        | {{ $registration->category->name }}
                                    @endif
                                </p>
                            </div>
                            <span class="text-xs text-gray-700 whitespace-nowrap">{{ $registration->created_at->diffForHumans() }}</span>
                        </div>
                    @empty
                        <p class="text-sm text-gray-700 py-3">No registrations yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-app-layout>