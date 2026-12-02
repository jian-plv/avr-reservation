<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReturnReservationRequest;
use App\Models\Reservation;
use App\Services\ReservationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CheckoutDeskController extends Controller
{
    public function index()
    {
        $today = today();

        // Today's approved reservations plus today's items that are already out / back.
        $todayList = Reservation::with(['item', 'user'])
            ->whereDate('res_date', $today)
            ->whereIn('status', [Reservation::STATUS_APPROVED, Reservation::STATUS_CHECKED_OUT, Reservation::STATUS_RETURNED])
            ->orderBy('start_time')
            ->get();

        // Items from earlier days that nobody has returned yet.
        $overdue = Reservation::with(['item', 'user'])
            ->where('status', Reservation::STATUS_CHECKED_OUT)
            ->whereDate('res_date', '<', $today)
            ->orderBy('res_date')
            ->get();

        return view('checkout.index', compact('todayList', 'overdue'));
    }

    public function checkOut(Request $request, Reservation $reservation, ReservationService $service)
    {
        Gate::authorize('checkOut', $reservation);
        $service->checkOut($reservation, $request->user());

        return back()->with('success', "{$reservation->item->item_name} checked out to {$reservation->user->name}.");
    }

    public function returnItem(ReturnReservationRequest $request, Reservation $reservation, ReservationService $service)
    {
        Gate::authorize('returnItem', $reservation);
        $service->returnItem($reservation, $request->user(), $request->validated('condition_notes'));

        return back()->with('success', "{$reservation->item->item_name} marked as returned.");
    }
}
