<?php

namespace App\Http\Controllers\WMS\system_management;

use App\Http\Controllers\Controller;
use App\Models\Core\Audit;
use App\Models\Wms\WmPrintingLayout;
use App\Models\Wms\WmWarehouse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class WmPrintingLayoutController extends Controller
{
    public function index(Request $request)
    {
        $warehouses = WmWarehouse::where('isactive', 1)
            ->select('id', 'code', 'description')
            ->orderBy('code')
            ->get();

        $selectedWarehouseId = (int) ($request->get('warehouse_id') ?: ($request->user()->warehouse_id ?: ($warehouses->first()->id ?? 0)));
        $layoutcode = (string) ($request->get('layoutcode') ?: 'DEFAULT');

        $layout = null;
        $layoutcodes = [];

        if ($selectedWarehouseId) {
            $layout = WmPrintingLayout::where('warehouse_id', $selectedWarehouseId)
                ->where('layoutcode', $layoutcode)
                ->first();

            $layoutcodes = WmPrintingLayout::where('warehouse_id', $selectedWarehouseId)
                ->orderBy('layoutcode')
                ->pluck('layoutcode')
                ->values()
                ->all();
        }

        return Inertia::render('WMS/system-admin/printinglayout/index', [
            'warehouses' => $warehouses,
            'selectedWarehouse' => $selectedWarehouseId ?: null,
            'layoutcode' => $layoutcode,
            'layoutcodes' => $layoutcodes,
            'layout' => $layout,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'warehouse_id' => 'required|integer|exists:wm_warehouse,id',
            'layoutcode' => 'required|string|max:50',
            'name' => 'nullable|string|max:100',
            'layout' => 'nullable',
            'canvas_width' => 'nullable|integer|min:100|max:3000',
            'canvas_height' => 'nullable|integer|min:100|max:3000',
            'isactive' => 'nullable|boolean',
        ]);

        $layout = $request->input('layout');
        if (is_string($layout)) {
            $decoded = json_decode($layout, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw ValidationException::withMessages(['layout' => 'Invalid layout JSON.']);
            }
            $layout = $decoded;
        }

        if ($layout !== null && !is_array($layout)) {
            throw ValidationException::withMessages(['layout' => 'Invalid layout.']);
        }

        $key = [
            'warehouse_id' => (int) $validated['warehouse_id'],
            'layoutcode' => (string) $validated['layoutcode'],
        ];

        $record = WmPrintingLayout::firstOrNew($key);

        $username = $request->user()->name ?? 'system';

        $record->fill([
            'name' => $validated['name'] ?? null,
            'layout' => $layout,
            'canvas_width' => $validated['canvas_width'] ?? ($record->canvas_width ?: 500),
            'canvas_height' => $validated['canvas_height'] ?? ($record->canvas_height ?: 300),
            'isactive' => array_key_exists('isactive', $validated) ? (bool) $validated['isactive'] : ($record->exists ? $record->isactive : true),
            'updatedby' => $username,
        ]);

        if (!$record->exists) {
            $record->createdby = $username;
        }

        $record->save();

        Audit::create([
            'user_type' => get_class($request->user()),
            'user_id' => $request->user()->id ?? null,
            'event' => $record->wasRecentlyCreated ? 'create' : 'update',
            'auditable_type' => WmPrintingLayout::class,
            'auditable_id' => $record->id,
            'old_values' => $record->wasRecentlyCreated ? null : $record->getOriginal(),
            'new_values' => $record->getChanges(),
            'url' => request()->fullUrl(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        return redirect()
            ->route('wms.printinglayout.index', [
                'warehouse_id' => $record->warehouse_id,
                'layoutcode' => $record->layoutcode,
            ])
            ->with('success', 'Printing layout saved successfully.');
    }

    public function update(Request $request, $id)
    {
        $layout = WmPrintingLayout::findOrFail($id);

        $validated = $request->validate([
            'name' => 'nullable|string|max:100',
            'layout' => 'nullable',
            'canvas_width' => 'nullable|integer|min:100|max:3000',
            'canvas_height' => 'nullable|integer|min:100|max:3000',
            'isactive' => 'nullable|boolean',
        ]);

        $layoutValue = $request->input('layout');
        if (is_string($layoutValue)) {
            $decoded = json_decode($layoutValue, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw ValidationException::withMessages(['layout' => 'Invalid layout JSON.']);
            }
            $layoutValue = $decoded;
        }

        if ($layoutValue !== null && !is_array($layoutValue)) {
            throw ValidationException::withMessages(['layout' => 'Invalid layout.']);
        }

        $layout->fill([
            'name' => $validated['name'] ?? $layout->name,
            'layout' => array_key_exists('layout', $validated) ? $layoutValue : $layout->layout,
            'canvas_width' => $validated['canvas_width'] ?? $layout->canvas_width,
            'canvas_height' => $validated['canvas_height'] ?? $layout->canvas_height,
            'isactive' => array_key_exists('isactive', $validated) ? (bool) $validated['isactive'] : $layout->isactive,
            'updatedby' => $request->user()->name ?? 'system',
        ]);

        $layout->save();

        Audit::create([
            'user_type' => get_class($request->user()),
            'user_id' => $request->user()->id ?? null,
            'event' => 'update',
            'auditable_type' => WmPrintingLayout::class,
            'auditable_id' => $layout->id,
            'old_values' => json_encode($layout->getOriginal()),
            'new_values' => json_encode($layout->getChanges()),
            'url' => request()->fullUrl(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        return redirect()
            ->route('wms.printinglayout.index', [
                'warehouse_id' => $layout->warehouse_id,
                'layoutcode' => $layout->layoutcode,
            ])
            ->with('success', 'Printing layout updated successfully.');
    }

    public function destroy($id)
    {
        $layout = WmPrintingLayout::findOrFail($id);
        $layout->delete();

        Audit::create([
            'user_type' => get_class(request()->user()),
            'user_id' => request()->user()->id ?? null,
            'event' => 'delete',
            'auditable_type' => WmPrintingLayout::class,
            'auditable_id' => $layout->id,
            'old_values' => json_encode($layout->getOriginal()),
            'new_values' => null,
            'url' => request()->fullUrl(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        return redirect()
            ->route('wms.printinglayout.index', [
                'warehouse_id' => $layout->warehouse_id,
                'layoutcode' => $layout->layoutcode,
            ])
            ->with('success', 'Printing layout deleted successfully.');
    }
}
