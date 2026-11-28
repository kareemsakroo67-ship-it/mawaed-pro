<?php

namespace App\Http\Controllers\Queue;

use App\Http\Controllers\Controller;
use App\Models\BusinessSetting;
use App\Models\QueueTicket;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class QueueController extends Controller
{
    public function index(): Response
    {
        $settings = BusinessSetting::current();
        $serving = QueueTicket::nowServing();

        return Inertia::render('Queue/Index', [
            'enabled' => (bool) $settings->queue_enabled,
            'services' => Service::where('active', true)->orderBy('name')->get(['id', 'name', 'duration_minutes']),
            'board' => [
                'now_serving' => $serving?->number,
                'waiting_count' => QueueTicket::today()->where('status', 'waiting')->count(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $settings = BusinessSetting::current();
        abort_unless($settings->queue_enabled, 404);

        $data = $request->validate([
            'guest_name' => ['required', 'string', 'max:100'],
            'guest_phone' => ['required', 'string', 'regex:/^01[0-9]{9}$/'],
            'service_id' => ['nullable', 'exists:services,id'],
        ], [
            'guest_phone.regex' => 'رقم الموبايل لازم يكون 11 رقم ويبدأ بـ 01',
        ]);

        $ticket = QueueTicket::create([
            'reference' => QueueTicket::makeReference(),
            'number' => QueueTicket::nextNumber(),
            'guest_name' => $data['guest_name'],
            'guest_phone' => $data['guest_phone'],
            'service_id' => $data['service_id'] ?? null,
            'status' => 'waiting',
        ]);

        return redirect()->route('queue.ticket', $ticket->reference)
            ->with('success', 'رقمك في الدور: '.$ticket->number);
    }

    public function show(string $reference): Response
    {
        $ticket = QueueTicket::where('reference', $reference)->firstOrFail();
        $serving = QueueTicket::nowServing();
        $ahead = $ticket->position();
        $minutes = $ticket->service?->duration_minutes ?? 20;

        return Inertia::render('Queue/Ticket', [
            'ticket' => [
                'reference' => $ticket->reference,
                'number' => $ticket->number,
                'guest_name' => $ticket->guest_name,
                'status' => $ticket->status,
                'service' => $ticket->service?->name,
            ],
            'board' => [
                'now_serving' => $serving?->number,
                'ahead' => $ahead,
                'estimated_minutes' => $ahead * $minutes,
            ],
        ]);
    }

    public function cancel(string $reference): RedirectResponse
    {
        $ticket = QueueTicket::where('reference', $reference)->firstOrFail();

        if ($ticket->status === 'waiting') {
            $ticket->update(['status' => 'cancelled']);
        }

        return back()->with('success', 'اتلغى رقمك في الدور.');
    }
}
