<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BusinessSetting;
use App\Models\QueueTicket;
use App\Support\NoShowMemory;
use App\Support\WhatsApp;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class QueueController extends Controller
{
    public function index(): Response
    {
        $business = BusinessSetting::current();

        $noShowCounts = NoShowMemory::counts();

        $waiting = QueueTicket::today()->where('status', 'waiting')->orderBy('number')->get()
            ->map(function (QueueTicket $t) use ($business, $noShowCounts) {
                return [
                    'id' => $t->id,
                    'number' => $t->number,
                    'guest_name' => $t->guest_name,
                    'guest_phone' => $t->guest_phone,
                    'service' => $t->service?->name,
                    'past_no_shows' => $noShowCounts->get(NoShowMemory::key($t->guest_phone), 0),
                    'nudge_url' => WhatsApp::link($t->guest_phone,
                        'أهلاً '.$t->guest_name.'، دورك في '.$business->name.' قرب. رقمك '.$t->number.'. لو مش هتقدر تيجي رد علينا.'),
                ];
            });

        $serving = QueueTicket::nowServing();

        return Inertia::render('Admin/Queue', [
            'enabled' => (bool) $business->queue_enabled,
            'serving' => $serving ? [
                'id' => $serving->id,
                'number' => $serving->number,
                'guest_name' => $serving->guest_name,
                'guest_phone' => $serving->guest_phone,
                'service' => $serving->service?->name,
                'called_at' => $serving->called_at?->format('H:i'),
                'past_no_shows' => $noShowCounts->get(NoShowMemory::key($serving->guest_phone), 0),
            ] : null,
            'waiting' => $waiting,
            'done_count' => QueueTicket::today()->where('status', 'done')->count(),
            'no_show_count' => QueueTicket::today()->where('status', 'no_show')->count(),
        ]);
    }

    /** Calling next marks whoever is at the counter as done, then calls the first waiting number. */
    public function callNext(): RedirectResponse
    {
        $current = QueueTicket::nowServing();
        if ($current) {
            $current->update(['status' => 'done']);
        }

        $next = QueueTicket::today()->where('status', 'waiting')->orderBy('number')->first();
        if ($next) {
            $next->update(['status' => 'called', 'called_at' => now()]);

            return back()->with('success', 'دلوقتي بيتكشف رقم '.$next->number);
        }

        return back()->with('success', 'مفيش حد مستني في الدور.');
    }

    public function done(QueueTicket $ticket): RedirectResponse
    {
        $ticket->update(['status' => 'done']);

        return back()->with('success', 'تمت الزيارة لرقم '.$ticket->number);
    }

    public function noShow(QueueTicket $ticket): RedirectResponse
    {
        $ticket->update(['status' => 'no_show']);

        return back()->with('success', 'اتسجل إن رقم '.$ticket->number.' ما حضرش.');
    }

    public function remove(QueueTicket $ticket): RedirectResponse
    {
        if ($ticket->status === 'waiting') {
            $ticket->update(['status' => 'cancelled']);
        }

        return back()->with('success', 'اتشال رقم '.$ticket->number.' من الدور.');
    }
}
