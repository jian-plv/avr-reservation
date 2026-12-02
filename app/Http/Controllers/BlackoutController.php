<?php

namespace App\Http\Controllers;

use App\Http\Requests\BlackoutRequest;
use App\Models\FacilityEquipment;
use App\Models\MaintenanceBlackout;
use App\Models\Reservation;

class BlackoutController extends Controller
{
    public function index()
    {
        return view('blackouts.index', [
            'blackouts' => MaintenanceBlackout::with('item')->whereDate('end_date', '>=', today())->orderBy('start_date')->get(),
            'items' => FacilityEquipment::where('status', '!=', 'Retired')->orderBy('item_name')->get(['id', 'item_name']),
        ]);
    }

    public function store(BlackoutRequest $request)
    {
        $data = $request->validated();
        $blackout = MaintenanceBlackout::create($data + ['created_by' => $request->user()->id]);

        // Existing bookings are not cancelled automatically; warn so the admin can follow up.
        $affected = Reservation::active()
            ->whereBetween('res_date', [$blackout->start_date->toDateString(), $blackout->end_date->toDateString()])
            ->when($blackout->item_id, fn ($q, $id) => $q->where('item_id', $id))
            ->count();

        $redirect = redirect()->route('blackouts.index')->with('success', 'Blackout dates saved. New bookings are now blocked on these dates.');

        return $affected
            ? $redirect->with('warning', "{$affected} existing reservation(s) fall inside these dates. Ask the teachers to cancel or reschedule them.")
            : $redirect;
    }

    public function destroy(MaintenanceBlackout $blackout)
    {
        $blackout->delete();

        return back()->with('success', 'Blackout removed.');
    }
}
