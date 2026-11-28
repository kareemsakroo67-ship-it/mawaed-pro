<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ServiceResource;
use App\Models\Service;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ServiceController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return ServiceResource::collection(Service::where('active', true)->orderBy('name')->get());
    }

    public function show(Service $service): ServiceResource
    {
        abort_unless($service->active, 404);

        return new ServiceResource($service);
    }
}
