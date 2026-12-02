<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReservationRequest;
use App\Models\FacilityEquipment;
use App\Models\Reservation;
use App\Services\ReservationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ReservationController extends Controller
{
    /** Faculty: "My Reservations". In-charge / admin: every reservation. */
    public function index(Request $request)
    {
        $user = $request->user();

        $query = Reservation::with(['item', 'user'])->orderByDesc('res_date')->orderByDesc('start_time');

        if ($user->isFaculty()) {
            $query->where('user_id', $user->id);
        }
        if (in_array($request->query('status'), Reservation::STATUSES, true)) {
            $query->where('status', $request->query('status'));
        }

        return view('reservations.index', [
            'reservations' => $query->paginate(15)->withQueryString(),
            'statuses' => Reservation::STATUSES,
        ]);
    }

    public function create(Request $request)
    {
        $items = FacilityEquipment::bookable()
            ->orderBy('category')->orderBy('item_name')
            ->get(['id', 'item_name', 'category', 'total_qty', 'available_qty']);

        return view('reservations.create', [
            'items' => $items,
            // Optional prefill, e.g. when clicking an open cell on the weekly schedule.
            'prefill' => $request->only(['item_id', 'res_date', 'start_time', 'end_time']),
        ]);
    }

    public function store(StoreReservationRequest $request, ReservationService $service)
    {
        // A ValidationException from the service (conflict found under lock) redirects back with the messages.
        $service->create($request->user(), $request->validated());

        return redirect()->route('reservations.index')
            ->with('success', 'Reservation submitted. The Lab In-Charge will review it shortly.');
    }

    public function cancel(Reservation $reservation, ReservationService $service)
    {
        Gate::authorize('cancel', $reservation);
        $service->cancel($reservation);

        return back()->with('success', 'Reservation cancelled.');
    }
}
