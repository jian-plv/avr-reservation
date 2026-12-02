<?php

namespace App\Http\Controllers;

use App\Http\Requests\FacilityRequest;
use App\Models\FacilityEquipment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FacilityController extends Controller
{
    public function index(Request $request)
    {
        $items = FacilityEquipment::query()
            ->when(in_array($request->query('category'), FacilityEquipment::CATEGORIES, true),
                fn ($q) => $q->where('category', $request->query('category')))
            ->orderBy('category')->orderBy('item_name')
            ->paginate(20)->withQueryString();

        return view('facilities.index', ['items' => $items]);
    }

    public function create()
    {
        return view('facilities.create');
    }

    public function store(FacilityRequest $request)
    {
        $data = $request->validated();
        $data['available_qty'] = $data['total_qty']; // brand-new items are fully on the shelf

        FacilityEquipment::create($data);

        return redirect()->route('facilities.index')->with('success', 'Item added to the catalog.');
    }

    public function edit(FacilityEquipment $facility)
    {
        return view('facilities.edit', ['item' => $facility]);
    }

    public function update(FacilityRequest $request, FacilityEquipment $facility)
    {
        $data = $request->validated();

        DB::transaction(function () use ($facility, $data) {
            // Lock so a checkout/return cannot change available_qty while we recompute it.
            $item = FacilityEquipment::lockForUpdate()->findOrFail($facility->id);

            $out = $item->total_qty - $item->available_qty; // units currently checked out

            if ($data['total_qty'] < $out) {
                throw ValidationException::withMessages([
                    'total_qty' => "{$out} unit(s) are currently checked out, so the total cannot be lower than {$out}.",
                ]);
            }

            // Keep "units checked out" constant and move available_qty with the new total.
            $data['available_qty'] = $data['total_qty'] - $out;
            $item->update($data);
        });

        return redirect()->route('facilities.index')->with('success', 'Item updated.');
    }

    public function destroy(FacilityEquipment $facility)
    {
        // Reservation history must be preserved; retire the item instead of deleting it.
        if ($facility->reservations()->exists()) {
            return back()->withErrors(['facility' => 'This item has reservation history and cannot be deleted. Set its status to Retired instead.']);
        }

        $facility->delete();

        return redirect()->route('facilities.index')->with('success', 'Item deleted.');
    }
}
