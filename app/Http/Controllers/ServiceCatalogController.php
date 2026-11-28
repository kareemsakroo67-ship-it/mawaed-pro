<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class ServiceCatalogController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Services/Index', [
            'services' => Service::where('active', true)
                ->withCount(['staff' => fn ($q) => $q->staff()])
                ->orderBy('price_egp')
                ->get(),
        ]);
    }

    public function show(Service $service): Response
    {
        abort_unless($service->active, 404);

        return Inertia::render('Services/Show', [
            'service' => $service,
            'staff' => $service->staff()->staff()->get(['users.id', 'users.name']),
            'reviews' => $service->appointments()
                ->whereHas('review')
                ->with(['review', 'client:id,name'])
                ->latest('starts_at')
                ->limit(5)
                ->get()
                ->map(fn ($a) => [
                    'client' => $a->client->name,
                    'rating' => $a->review->rating,
                    'comment' => $a->review->comment,
                    'created_at' => $a->review->created_at->toDateString(),
                ]),
        ]);
    }
}
