<?php

namespace App\Http\Controllers;

use App\Http\Requests\RejectReservationRequest;
use App\Models\Reservation;
use App\Services\ReservationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ApprovalController extends Controller
{
    public function index()
    {
        $pending = Reservation::with(['item', 'user'])
            ->where('status', Reservation::STATUS_PENDING)
            ->orderBy('res_date')->orderBy('start_time')
            ->get();

        return view('approvals.index', compact('pending'));
    }

    public function approve(Request $request, Reservation $reservation, ReservationService $service)
    {
        Gate::authorize('approve', $reservation);
        $service->approve($reservation, $request->user());

        return back()->with('success', 'Reservation approved.');
    }

    public function reject(RejectReservationRequest $request, Reservation $reservation, ReservationService $service)
    {
        Gate::authorize('reject', $reservation);
        $service->reject($reservation, $request->user(), $request->validated('rejection_reason'));

        return back()->with('success', 'Reservation rejected.');
    }
}
