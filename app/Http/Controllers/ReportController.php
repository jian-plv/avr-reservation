<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        [$from, $to] = $this->range($request);

        $utilization = $this->utilization($from, $to);

        $statusCounts = Reservation::whereDate('res_date', '>=', $from)->whereDate('res_date', '<=', $to)
            ->select('status', DB::raw('COUNT(*) as total'))->groupBy('status')->pluck('total', 'status');

        $topUsers = Reservation::query()
            ->join('users', 'users.id', '=', 'reservations.user_id')
            ->whereDate('res_date', '>=', $from)->whereDate('res_date', '<=', $to)
            ->groupBy('users.id', 'users.name')
            ->orderByDesc('total')->limit(5)
            ->get(['users.name', DB::raw('COUNT(*) as total')]);

        return view('reports.index', compact('utilization', 'statusCounts', 'topUsers', 'from', 'to'));
    }

    /** Monthly utilization export for the ICT / Property Coordinator. */
    public function export(Request $request)
    {
        [$from, $to] = $this->range($request);
        $rows = $this->utilization($from, $to);

        return response()->streamDownload(function () use ($rows, $from, $to) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ["Utilization report {$from} to {$to}"]);
            fputcsv($out, ['Item', 'Category', 'Total requests', 'Fulfilled', 'Cancelled', 'Rejected', 'Booked hours', 'Returned with notes']);
            foreach ($rows as $r) {
                fputcsv($out, [$r->item_name, str_replace('_', ' ', $r->category), $r->total_requests, $r->fulfilled,
                    $r->cancelled, $r->rejected, round($r->hours_booked, 1), $r->with_notes]);
            }
            fclose($out);
        }, "utilization-{$from}-to-{$to}.csv", ['Content-Type' => 'text/csv']);
    }

    /** @return array{0: string, 1: string} Defaults to the current month. */
    private function range(Request $request): array
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $from = $validated['from'] ?? today()->startOfMonth()->toDateString();
        $to = $validated['to'] ?? Carbon::parse($from)->endOfMonth()->toDateString();

        return [$from, $to];
    }

    private function utilization(string $from, string $to)
    {
        // Duration arithmetic differs by database; the CASE expressions below are portable.
        $durationHours = match (DB::connection()->getDriverName()) {
            'pgsql' => 'EXTRACT(EPOCH FROM (reservations.end_time - reservations.start_time)) / 3600.0',
            'sqlite' => '(julianday(reservations.end_time) - julianday(reservations.start_time)) * 24.0',
            default => 'TIME_TO_SEC(TIMEDIFF(reservations.end_time, reservations.start_time)) / 3600.0',
        };

        // "Fulfilled" = approved at some point (Approved, Checked_Out, Returned).
        return Reservation::query()
            ->join('facilities_equipment as f', 'f.id', '=', 'reservations.item_id')
            ->whereDate('res_date', '>=', $from)->whereDate('res_date', '<=', $to)
            ->groupBy('f.id', 'f.item_name', 'f.category')
            ->orderByDesc('hours_booked')
            ->get([
                'f.id', 'f.item_name', 'f.category',
                DB::raw('COUNT(*) as total_requests'),
                DB::raw("SUM(CASE WHEN reservations.status IN ('Approved','Checked_Out','Returned') THEN 1 ELSE 0 END) as fulfilled"),
                DB::raw("SUM(CASE WHEN reservations.status = 'Cancelled' THEN 1 ELSE 0 END) as cancelled"),
                DB::raw("SUM(CASE WHEN reservations.status = 'Rejected' THEN 1 ELSE 0 END) as rejected"),
                DB::raw("COALESCE(SUM(CASE WHEN reservations.status IN ('Approved','Checked_Out','Returned') THEN {$durationHours} ELSE 0 END), 0) as hours_booked"),
                DB::raw("SUM(CASE WHEN reservations.status = 'Returned' AND reservations.condition_notes IS NOT NULL AND reservations.condition_notes <> '' THEN 1 ELSE 0 END) as with_notes"),
            ]);
    }
}
