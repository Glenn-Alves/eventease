<?php

namespace App\Support;

use App\Models\Event;

class SlotInfo
{
    // state: closed, full, external, low, or open
    public static function event(Event $event, int $taken): array
    {
        $total = (int) $event->total_slots;
        $left = max($total - $taken, 0);
        $external = $event->registration_mode === 'external';

        $state = match (true) {
            ! $event->isRegistrationOpen() => 'closed',
            ! $external && $left <= 0 => 'full',
            $external => 'external',
            $left <= max(3, (int) ceil($total * 0.1)) => 'low',
            default => 'open',
        };

        return [
            'taken' => $taken,
            'total' => $total,
            'left' => $left,
            'percent' => $total > 0 ? min(100, (int) round($taken / $total * 100)) : 0,
            'state' => $state,
        ];
    }

    // state: closed, full, or open
    public static function category($category): array
    {
        $taken = (int) ($category->registrations_count ?? 0);
        $left = max((int) $category->slots - $taken, 0);

        return [
            'taken' => $taken,
            'slots' => (int) $category->slots,
            'left' => $left,
            'state' => $category->isClosed() ? 'closed' : ($left <= 0 ? 'full' : 'open'),
        ];
    }
}