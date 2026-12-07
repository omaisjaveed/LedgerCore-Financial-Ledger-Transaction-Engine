<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReconciliationRunResource;
use App\Models\ReconciliationRun;
use App\Services\Reconciliation\ReconciliationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ReconciliationController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $runs = ReconciliationRun::query()
            ->withCount('findings')
            ->orderByDesc('id')
            ->paginate(20);

        return ReconciliationRunResource::envelopeCollection($runs, 'Reconciliation runs.');
    }

    public function store(Request $request, ReconciliationService $reconciliation): JsonResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $run = $reconciliation->run($request->user());

        return (new ReconciliationRunResource($run))
            ->additional(['api_message' => 'Reconciliation completed.'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, ReconciliationRun $reconciliationRun): ReconciliationRunResource
    {
        abort_unless($request->user()?->isAdmin(), 403);

        return (new ReconciliationRunResource(
            $reconciliationRun->load(['findings' => fn ($q) => $q->orderBy('id')])
        ))->additional(['api_message' => 'Reconciliation run details.']);
    }
}
