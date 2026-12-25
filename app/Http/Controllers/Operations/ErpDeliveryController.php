<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Models\DeliveryPersonnel;
use App\Models\DeliveryZone;
use App\Models\Lot;
use App\Models\SalesOrder;
use App\Models\Shipment;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ErpDeliveryController extends Controller
{
    public function pendingDispatch()
    {
        $orders = SalesOrder::query()
            ->with(['customer', 'warehouse', 'deliveryZone', 'lines.item'])
            ->whereIn('status', ['confirmed', 'processing', 'ready_for_dispatch', 'partially_dispatched'])
            ->latest()
            ->paginate(20);
        $warehouses = Warehouse::query()->where('is_active', true)->get();
        $personnel = DeliveryPersonnel::query()->where('is_active', true)->get();
        $zones = DeliveryZone::query()->where('is_active', true)->get();
        $lots = Lot::query()->where('status', 'released')->get()->groupBy('item_id');

        return view('operations.erp.delivery.pending', compact('orders', 'warehouses', 'personnel', 'zones', 'lots'));
    }

    public function shipments(Request $request)
    {
        $query = Shipment::query()->with(['salesOrder.customer', 'warehouse', 'deliveryZone', 'deliveryPersonnel', 'lines.item', 'lines.lot'])->latest('dispatched_at');
        if ($request->filled('delivery_status')) {
            $query->where('delivery_status', $request->string('delivery_status'));
        }
        $shipments = $query->paginate(20)->withQueryString();
        $personnel = DeliveryPersonnel::query()->where('is_active', true)->get();
        $zones = DeliveryZone::query()->where('is_active', true)->get();

        return view('operations.erp.delivery.shipments', compact('shipments', 'personnel', 'zones'));
    }

    public function updateShipmentStatus(Request $request, Shipment $shipment): RedirectResponse
    {
        $data = $request->validate([
            'delivery_status' => ['required', 'in:pending_dispatch,dispatched,in_transit,out_for_delivery,delivered,delivery_failed,rescheduled,returned_to_warehouse'],
            'delivery_personnel_id' => ['nullable', 'exists:delivery_personnel,id'],
            'delivery_zone_id' => ['nullable', 'exists:delivery_zones,id'],
            'proof_of_delivery_notes' => ['nullable', 'string', 'max:1000'],
            'failure_reason' => ['nullable', 'string', 'max:1000'],
            'scheduled_date' => ['nullable', 'date'],
        ]);

        DB::transaction(function () use ($shipment, $data) {
            $shipment->fill($data);
            if ($data['delivery_status'] === 'delivered') {
                $shipment->delivered_at = now();
                $order = $shipment->salesOrder()->with('lines')->lockForUpdate()->first();
                if ($order) {
                    foreach ($shipment->lines as $sLine) {
                        $oLine = $order->lines->firstWhere('id', $sLine->sales_order_line_id);
                        if ($oLine) {
                            $oLine->qty_delivered = $oLine->qty_dispatched;
                            $oLine->save();
                        }
                    }
                    $order->status = 'delivered';
                    $order->save();
                }
            } elseif ($data['delivery_status'] === 'delivery_failed') {
                $shipment->failed_at = now();
                $shipment->salesOrder?->update(['status' => 'delivery_failed']);
            }
            $shipment->save();
        });

        flash()->success("Shipment {$shipment->number} updated to {$data['delivery_status']}.");

        return back();
    }

    public function tracking()
    {
        $shipments = Shipment::query()
            ->with(['salesOrder.customer', 'deliveryPersonnel', 'deliveryZone'])
            ->whereIn('delivery_status', ['dispatched', 'in_transit', 'out_for_delivery', 'rescheduled'])
            ->latest('dispatched_at')
            ->paginate(20);

        return view('operations.erp.delivery.tracking', compact('shipments'));
    }

    public function personnel()
    {
        $personnel = DeliveryPersonnel::query()->with('zone')->withCount('shipments')->orderBy('name')->get();
        $zones = DeliveryZone::query()->where('is_active', true)->orderBy('name')->get();

        return view('operations.erp.delivery.personnel', compact('personnel', 'zones'));
    }

    public function storePersonnel(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:32', 'unique:delivery_personnel,code'],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:50'],
            'vehicle_type' => ['nullable', 'string', 'max:64'],
            'vehicle_number' => ['nullable', 'string', 'max:64'],
            'assigned_zone_id' => ['nullable', 'exists:delivery_zones,id'],
            'status' => ['required', 'in:available,on_route,off_duty,inactive'],
        ]);

        DeliveryPersonnel::query()->create($data + ['is_active' => $data['status'] !== 'inactive']);
        flash()->success('Delivery personnel added.');

        return back();
    }

    public function zones()
    {
        $zones = DeliveryZone::query()->withCount(['personnel', 'shipments'])->orderBy('name')->get();

        return view('operations.erp.delivery.zones', compact('zones'));
    }

    public function storeZone(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:32', 'unique:delivery_zones,code'],
            'name' => ['required', 'string', 'max:150'],
            'cities_covered' => ['nullable', 'string', 'max:500'],
            'delivery_charge' => ['required', 'numeric', 'min:0'],
            'free_delivery_min_amount' => ['nullable', 'numeric', 'min:0'],
            'estimated_days' => ['nullable', 'string', 'max:64'],
        ]);

        DeliveryZone::query()->create($data + ['is_active' => true]);
        flash()->success('Delivery zone created.');

        return back();
    }

    public function completed()
    {
        $shipments = Shipment::query()->with(['salesOrder.customer', 'deliveryPersonnel', 'deliveryZone'])->where('delivery_status', 'delivered')->latest('delivered_at')->paginate(20);

        return view('operations.erp.delivery.completed', compact('shipments'));
    }

    public function failed()
    {
        $shipments = Shipment::query()->with(['salesOrder.customer', 'deliveryPersonnel', 'deliveryZone'])->whereIn('delivery_status', ['delivery_failed', 'returned_to_warehouse'])->latest('updated_at')->paginate(20);

        return view('operations.erp.delivery.failed', compact('shipments'));
    }
}
