<?php

namespace App\Http\Controllers;

use App\Models\FacilityEquipment;
use App\Models\Reservation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $today = today();

        // Everyone sees what is happening in the labs today.
        $todayBookings = Reservation::with(['item', 'user'])
            ->active()
            ->whereDate('res_date', $today)
            ->orderBy('start_time')
            ->get();

        $stats = $this->statsFor($user, $today);

        if ($user->isFaculty()) {
            $mine = Reservation::where('user_id', $user->id);
            $queueTitle = 'My upcoming reservations';
            $queue = (clone $mine)->with('item')->active()->whereDate('res_date', '>=', $today)
                ->orderBy('res_date')->orderBy('start_time')->limit(6)->get();
        } elseif ($user->isLabInCharge()) {
            $queueTitle = 'Next requests to review';
            $queue = Reservation::with(['item', 'user'])->where('status', 'Pending')
                ->orderBy('res_date')->orderBy('start_time')->limit(6)->get();
        } else {
            $queueTitle = 'Latest reservations';
            $queue = Reservation::with(['item', 'user'])->latest()->limit(6)->get();
        }

        return view('dashboard', compact('stats', 'queueTitle', 'queue', 'todayBookings'));
    }

    public function stats(Request $request): JsonResponse
    {
        return response()->json([
            'stats' => $this->statsFor($request->user(), today()),
            'updated_at' => now()->toIso8601String(),
        ])->header('Cache-Control', 'private, no-store');
    }

    private function statsFor(User $user, Carbon $today): array
    {
        if ($user->isFaculty()) {
            $mine = Reservation::where('user_id', $user->id);

            return [
                ['Pending approval', (clone $mine)->where('status', 'Pending')->count(), route('reservations.index', ['status' => 'Pending'])],
                ['Approved', (clone $mine)->where('status', 'Approved')->whereDate('res_date', '>=', $today)->count(), route('reservations.index', ['status' => 'Approved'])],
                ['Currently borrowed', (clone $mine)->where('status', 'Checked_Out')->count(), route('reservations.index', ['status' => 'Checked_Out'])],
            ];
        }

        if ($user->isLabInCharge()) {
            return [
                ['Waiting for approval', Reservation::where('status', 'Pending')->count(), route('approvals.index')],
                ["Today's check-outs", Reservation::where('status', 'Approved')->whereDate('res_date', $today)->count(), route('checkout.index')],
                ['Items currently out', Reservation::where('status', 'Checked_Out')->count(), route('checkout.index')],
                ['Overdue returns', Reservation::where('status', 'Checked_Out')->whereDate('res_date', '<', $today)->count(), route('checkout.index')],
            ];
        }

        return [
            ['Facilities & equipment', FacilityEquipment::where('status', '!=', 'Retired')->count(), route('facilities.index')],
            ['Under maintenance', FacilityEquipment::where('status', 'Maintenance')->count(), route('facilities.index')],
            ['Reservations this month', Reservation::whereMonth('res_date', $today->month)->whereYear('res_date', $today->year)->count(), route('reports.index')],
            ['User accounts', User::count(), route('users.index')],
        ];
    }
}
