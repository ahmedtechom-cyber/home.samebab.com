<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeliveryMan;
use App\Models\DmShift;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DmShiftController extends Controller
{
    public function index(): View
    {
        $shifts = DmShift::withCount(['deliveryMen' => fn ($q) => $q->withoutGlobalScopes()])
            ->orderBy('start_time')
            ->paginate(config('default_pagination'));

        return view('admin-views.delivery-man.shift.index', compact('shifts'));
    }

    public function store(Request $request): RedirectResponse
    {
        DmShift::create($this->validated($request));
        Toastr::success(translate('Added successfully'));

        return redirect()->route('admin.users.delivery-man.shift.index');
    }

    public function edit(int|string $id): View
    {
        $shift = DmShift::findOrFail($id);

        return view('admin-views.delivery-man.shift.edit', compact('shift'));
    }

    public function update(Request $request, int|string $id): RedirectResponse
    {
        DmShift::findOrFail($id)->update($this->validated($request));
        Toastr::success(translate('Updated successfully'));

        return redirect()->route('admin.users.delivery-man.shift.index');
    }

    public function status(int|string $id, int $status): RedirectResponse
    {
        DmShift::findOrFail($id)->update(['status' => $status ? 1 : 0]);
        Toastr::success(translate('Status updated'));

        return back();
    }

    public function delete(int|string $id): RedirectResponse
    {
        $shift = DmShift::findOrFail($id);
        DeliveryMan::withoutGlobalScopes()->where('shift_id', $shift->id)->update(['shift_id' => null]);
        $shift->delete();
        Toastr::success(translate('Deleted successfully'));

        return back();
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:191',
            'start_time' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'end_time' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'days' => 'nullable|array',
            'days.*' => 'integer|between:0,6',
        ]);

        $days = array_values(array_unique(array_map('intval', $data['days'] ?? [])));
        sort($days);
        $data['days'] = count($days) === 7 ? [] : $days;
        $data['status'] = (int) $request->input('status', 1) ? 1 : 0;

        return $data;
    }
}
