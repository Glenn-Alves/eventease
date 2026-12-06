
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <h2 class="text-lg font-semibold text-gray-800 sm:text-xl">Participant Dashboard</h2>
            <x-action :href="route('participant.registrations.index')" icon="ticket">My tickets</x-action>
        </div>
    </x-slot>

    <div class="mx-auto max-w-7xl space-y-4 px-4 py-6 sm:space-y-6 sm:px-6 sm:py-12 lg:px-8">

        <p class="hidden text-gray-700 sm:block">Welcome, {{ auth()->user()->name }}. Find an event and register.</p>

       {{-- Quick numbers --}}
        <div class="grid grid-cols-[auto_1fr] gap-3 sm:grid-cols-2 sm:gap-4">
            <div class="rounded bg-white p-4 shadow sm:p-5">
                <p class="text-xs text-gray-700 sm:text-sm">My tickets</p>
                <p class="text-2xl font-bold sm:text-3xl">{{ $myCount }}</p>
            </div>

            <div class="min-w-0 rounded bg-white p-4 shadow sm:p-5">
                <p class="text-xs text-gray-700 sm:text-sm">My next event</p>

                @if ($nextRegistered)
                    <p class="mt-1 line-clamp-2 font-semibold">{{ $nextRegistered->event->title }}</p>
                    <p class="text-sm text-gray-700">
                        {{ $nextRegistered->event->event_date->format('M d, Y') }} at
                        {{ \Carbon\Carbon::parse($nextRegistered->event->event_time)->format('h:i A') }}
                    </p>
                @else
                    <p class="mt-1 text-sm text-gray-700">No upcoming event yet.</p>
                @endif
            </div>
        </div>
        
        {{-- Menu and events --}}
        <div class="flex flex-col md:flex-row gap-6">

            <x-event-type-menu
                route-name="participant.dashboard"
                :type="$type"
                :counts="$counts"
            />

            {{-- Event filters and cards --}}
            <div class="min-w-0 flex-1 space-y-6"
                x-data="{ loading: false }"
                x-on:events-loading.window="loading = true; setTimeout(() => loading = false, 8000)"
                x-on:pageshow.window="if ($event.persisted) loading = false">

                <x-event-filters
                    route-name="participant.dashboard"
                    :filters="$filters"
                    :type="$type"
                    :count="$events->count()"
                />

                {{-- Placeholder cards, shown the moment a search or filter is sent --}}
                <div x-show="loading" style="display: none;" role="status"
                    class="grid content-start gap-6 sm:grid-cols-2 lg:grid-cols-3">

                    <span class="sr-only">Loading events</span>

                    @for ($i = 0; $i < 6; $i++)
                        <x-event-card-skeleton />
                    @endfor

                </div>

                {{-- Real event cards --}}
                <div x-show="! loading" class="grid content-start gap-6 sm:grid-cols-2 lg:grid-cols-3">

                    @forelse ($events as $event)
                        <x-event-card
                            :event="$event"
                            :href="route('participant.events.show', $event)"
                            :registered="$registeredIds->contains($event->id)"
                        />
                    @empty
                        @if (\App\Support\EventFilters::active($filters))
                            <x-empty-state
                                class="col-span-full"
                                icon="search"
                                title="No events match your search"
                                text="Try different words, remove a filter, or pick another type from the menu."
                            >
                                <x-action
                                    :href="route('participant.dashboard', array_filter(['type' => $type]))"
                                    icon="close"
                                >
                                    Clear filters
                                </x-action>
                            </x-empty-state>
                        @else
                            <x-empty-state
                                class="col-span-full"
                                icon="calendar"
                                title="No upcoming events here yet"
                                text="Pick another type from the menu, or come back later."
                            />
                        @endif
                    @endforelse

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
