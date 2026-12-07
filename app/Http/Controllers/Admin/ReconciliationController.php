<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ReconciliationRun;
use App\Services\Reconciliation\ReconciliationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReconciliationController extends Controller
{
    public function index(): View
    {
        $runs = ReconciliationRun::query()
            ->with('triggeredBy')
            ->withCount('findings')
            ->latest('id')
            ->paginate(20);

        return view('admin.reconciliations.index', compact('runs'));
    }

    public function show(ReconciliationRun $reconciliationRun): View
    {
        $reconciliationRun->load([
            'triggeredBy',
            'findings' => fn ($q) => $q->orderBy('id'),
        ]);

        return view('admin.reconciliations.show', [
            'run' => $reconciliationRun,
        ]);
    }

    public function store(Request $request, ReconciliationService $reconciliation): RedirectResponse
    {
        $run = $reconciliation->run($request->user());

        return redirect()
            ->route('admin.reconciliations.show', $run)
            ->with('status', 'Reconciliation completed.');
    }
}
