<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\ClientNote;
use App\Models\User;
use App\Support\NoShowMemory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ClientController extends Controller
{
    public function index(Request $request): Response
    {
        $q = $request->validate(['q' => ['nullable', 'string', 'max:60']])['q'] ?? null;

        $clients = User::where('role', 'client')
            ->when($q, fn ($query) => $query->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%")))
            ->withCount([
                'clientAppointments as visits' => fn ($a) => $a->where('status', AppointmentStatus::Completed),
                'clientAppointments as upcoming' => fn ($a) => $a->where('status', AppointmentStatus::Confirmed)->where('starts_at', '>=', now()),
                'notes',
            ])
            ->withMax('clientAppointments as last_visit', 'starts_at')
            ->orderByDesc('last_visit')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Admin/Clients/Index', [
            'clients' => $clients,
            'filters' => ['q' => $q],
            'no_show_counts' => NoShowMemory::counts(),
        ]);
    }

    public function show(int $id): Response
    {
        $client = User::where('role', 'client')->findOrFail($id);

        $client->load(['notes.author:id,name']);

        return Inertia::render('Admin/Clients/Show', [
            'client' => $client->only(['id', 'name', 'email', 'phone']),
            'appointments' => $client->clientAppointments()
                ->with(['staff:id,name', 'service:id,name,price_egp'])
                ->latest('starts_at')->limit(30)->get(),
            'notes' => $client->notes->sortByDesc('created_at')->values()
                ->map(fn (ClientNote $n) => [
                    'id' => $n->id,
                    'body' => $n->body,
                    'author' => $n->author->name,
                    'created_at' => $n->created_at->format('Y-m-d H:i'),
                ]),
            'past_no_shows' => NoShowMemory::countForPhone($client->phone),
        ]);
    }

    public function storeNote(Request $request, int $id): RedirectResponse
    {
        $client = User::where('role', 'client')->findOrFail($id);

        $data = $request->validate(['body' => ['required', 'string', 'max:1000']]);

        $client->notes()->create([
            'body' => $data['body'],
            'created_by' => $request->user()->id,
        ]);

        return back();
    }
}
