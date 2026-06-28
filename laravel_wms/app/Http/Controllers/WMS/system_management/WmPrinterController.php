<?php

namespace App\Http\Controllers\WMS\system_management;

use App\Http\Controllers\Controller;
use App\Http\Requests\WMS\PrinterRequest;
use App\Models\Core\Audit;
use App\Models\Core\User;
use App\Models\Wms\WmPrinter;
use App\Traits\AuditableWMS;
use Illuminate\Http\Request;
use Inertia\Inertia;

class WmPrinterController extends Controller
{
    use AuditableWMS;
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $data = WmPrinter::orderBy('id')->get();
        return Inertia::render('WMS/system-admin/printer/index', [
            'masterlist' => $data
        ]);
    }

    public function getSystemPrinters()
    {
        $printers = [];
        try {
            // Execute PowerShell command to get printer names
            exec('powershell -command "Get-Printer | Select-Object -ExpandProperty Name"', $output, $return_var);

            if ($return_var === 0) {
                // Filter out empty lines and reset keys
                $printers = array_values(array_filter($output, function ($value) {
                    return !empty(trim($value));
                }));
            }
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }

        return response()->json(['printers' => $printers]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(PrinterRequest $request)
    {
        $data = $request->validated();

        $printer = WmPrinter::create([
            'printer_name' => $data['printer_name'],
            'isactive' => $data['isactive'] ?? true,
            'created_at' => now(),
        ]);

        // Log the creation to audit trail
            $this->logCreate(
                'wm_printer',           // Table name
                $printer->id,           // Record ID
                $data                // Data created
            );

            Audit::create([
                'user_type' => get_class(request()->user()),
                'user_id' => \Illuminate\Support\Facades\Auth::id(),
                'event' => 'create',
                'auditable_type' => WmPrinter::class,
                'auditable_id' => $printer->id,
                'new_values' => $printer->toJson(),
                'url' => request()->fullUrl(),
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);
        return redirect()->route('wms.printer.index')->with('success', 'Printer created successfully!');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(PrinterRequest $request, $id)
    {
        $data = $request->validated();

        $printer = WmPrinter::findOrFail($id);

        $printer->update([
            'printer_name' => $data['printer_name'],
            'isactive' => $data['isactive'] ?? true,
            'updated_at' => now(),
        ]);

        // Log the update to audit trail
            $this->logUpdate(
                'wm_printer',           // Table name
                $printer->id,           // Record ID
                $data                // Data updated
            );
        Audit::create([
            'user_type' => get_class(request()->user()),
            'user_id' => \Illuminate\Support\Facades\Auth::id(),
            'event' => 'update',
            'auditable_type' => WmPrinter::class,
            'auditable_id' => $printer->id,
            'old_values' => json_encode($printer->getOriginal()),
            'new_values' => json_encode($printer->getChanges()),
            'url' => request()->fullUrl(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
        return redirect()->route('wms.printer.index')->with('success', 'Printer updated successfully!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            // Find the unit of measure first
            $data = WmPrinter::findOrFail($id);

            // Check if the shortname exists in WmUserWarehouse's qtyuom column
            $hasDroptrips = User::where('printer_id', $data->id)->exists();

            if ($hasDroptrips) {
                return redirect()->back()->with('error', 'Cannot delete printer. It is used by another record.');
            }

            // Delete the warehouse
            $data->delete();
            $printer = WmPrinter::findOrFail($id);
            $printer->delete();

            Audit::create([
                'user_type' => get_class(request()->user()),
                'user_id' => \Illuminate\Support\Facades\Auth::id(),
                'event' => 'delete',
                'auditable_type' => WmPrinter::class,
                'auditable_id' => $printer->id,
                'old_values' => json_encode($printer->getOriginal()),
                'new_values' => null,
                'url' => request()->fullUrl(),
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            return redirect()->back()->with('success', 'Printer deleted successfully.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
