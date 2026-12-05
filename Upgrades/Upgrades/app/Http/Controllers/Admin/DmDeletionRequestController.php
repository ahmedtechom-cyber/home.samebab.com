<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DmDeletionRequest;
use App\Services\DeliveryMan\DeliveryManService;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DmDeletionRequestController extends Controller
{
    public function __construct(protected DeliveryManService $deliveryManService) {}

    public function index(): View
    {
        $requests = DmDeletionRequest::with('deliveryMan')
            ->orderByRaw("FIELD(status, 'pending', 'approved', 'rejected')")
            ->orderByDesc('created_at')
            ->paginate(config('default_pagination'));

        return view('admin-views.delivery-man.deletion-requests', compact('requests'));
    }

    public function approve(int|string $id): RedirectResponse
    {
        $request = DmDeletionRequest::findOrFail($id);

        if ($request->status !== 'pending') {
            Toastr::warning(translate('Request already processed'));
            return back();
        }

        $deliveryMan = $request->deliveryMan;

        if ($deliveryMan) {
            $this->deliveryManService->removeAccount($deliveryMan);
        }

        $request->update(['status' => 'approved']);
        Toastr::success(translate('Account deleted successfully'));

        return back();
    }

    public function reject(int|string $id): RedirectResponse
    {
        $request = DmDeletionRequest::findOrFail($id);

        if ($request->status !== 'pending') {
            Toastr::warning(translate('Request already processed'));
            return back();
        }

        $request->update(['status' => 'rejected']);
        Toastr::success(translate('Request rejected'));

        return back();
    }
}
