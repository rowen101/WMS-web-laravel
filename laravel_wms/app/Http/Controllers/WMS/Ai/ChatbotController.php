<?php

namespace App\Http\Controllers\WMS\Ai;

use App\Http\Controllers\Controller;
use App\Models\Wms\WmAiArtifact;
use App\Models\Wms\WmAiChatMessage;
use App\Models\Wms\WmAiChatSession;
use App\Models\Wms\WmIssuanceHeader;
use App\Models\Wms\WmLocation;
use App\Models\Wms\WmReceiptheader;
use App\Models\Wms\WmRoom;
use App\Models\Wms\WmWarehouse;
use App\Models\Wms\Views\ViewWmLocation;
use App\Models\Wms\Views\ViewWmMovementpending;
use App\Models\Wms\WmWarehouseKpi;
use App\Models\Wms\Views\ViewWmInventoryrecord;
use App\Models\Wms\WmItemmaster;
use App\Models\Wms\WmUnitofmeasure;
use App\Models\Wms\WmCustomer;
use App\Models\Wms\WmSupplier;
use App\Models\Wms\WmPrinter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Inertia\Inertia;

class ChatbotController extends Controller
{
    public function index(Request $request)
    {
        return Inertia::render('WMS/ai/Chatbot', [
            'artifact_id' => $request->query('artifact_id'),
        ]);
    }

    public function latest(Request $request)
    {
        $userId = auth()->id();
        $warehouseId = auth()->user()?->warehouse_id;

        $session = WmAiChatSession::query()
            ->where('user_id', $userId)
            ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->latest('id')
            ->with(['messages' => fn ($q) => $q->orderBy('id', 'asc')])
            ->first();

        return response()->json([
            'session' => $session,
        ]);
    }

    public function artifact(Request $request, WmAiArtifact $artifact)
    {
        if ($artifact->user_id !== auth()->id()) {
            abort(404);
        }

        return response()->json([
            'artifact' => $artifact,
        ]);
    }

    public function lookup(Request $request)
    {
        $request->validate([
            'q' => 'required|string|max:80',
        ]);

        $q = trim((string)$request->input('q'));
        $warehouseId = auth()->user()?->warehouse_id;

        if (!$warehouseId) {
            return response()->json([
                'ok' => false,
                'message' => 'No warehouse is set on your user.',
                'location' => [],
                'receipt' => null,
                'receipt_details' => [],
                'issuance' => null,
                'issuance_details' => [],
            ], 422);
        }

        $locationQuery = WmLocation::query()
            ->with(['room:id,code,description'])
            ->where('warehouse_id', $warehouseId)
            ->where('isactive', 1);

        $locations = $locationQuery
            ->where('loccode', $q)
            ->limit(1)
            ->get()
            ->map(function ($loc) {
                return [
                    'id' => (int)$loc->id,
                    'loccode' => (string)$loc->loccode,
                    'locationtype' => (string)$loc->locationtype,
                    'description' => (string)($loc->description ?? ''),
                    'room_code' => (string)($loc->room?->code ?? ''),
                    'room_description' => (string)($loc->room?->description ?? ''),
                    'batchcapacity' => $loc->batchcapacity,
                    'islockin' => (bool)($loc->islockin ?? false),
                    'islockout' => (bool)($loc->islockout ?? false),
                    'isoverflow' => (bool)($loc->isoverflow ?? false),
                    'isvirtual' => (bool)($loc->isvirtual ?? false),
                    'drivezone' => (string)($loc->drivezone ?? ''),
                ];
            })
            ->values()
            ->all();

        if (empty($locations) && $q !== '') {
            $locations = WmLocation::query()
                ->with(['room:id,code,description'])
                ->where('warehouse_id', $warehouseId)
                ->where('isactive', 1)
                ->where('loccode', 'like', '%' . $q . '%')
                ->orderBy('loccode')
                ->limit(20)
                ->get()
                ->map(function ($loc) {
                    return [
                        'id' => (int)$loc->id,
                        'loccode' => (string)$loc->loccode,
                        'locationtype' => (string)$loc->locationtype,
                        'description' => (string)($loc->description ?? ''),
                        'room_code' => (string)($loc->room?->code ?? ''),
                        'room_description' => (string)($loc->room?->description ?? ''),
                        'batchcapacity' => $loc->batchcapacity,
                        'islockin' => (bool)($loc->islockin ?? false),
                        'islockout' => (bool)($loc->islockout ?? false),
                        'isoverflow' => (bool)($loc->isoverflow ?? false),
                        'isvirtual' => (bool)($loc->isvirtual ?? false),
                        'drivezone' => (string)($loc->drivezone ?? ''),
                    ];
                })
                ->values()
                ->all();
        }

        $receipt = WmReceiptheader::query()
            ->with(['receiptDetails.itemMaster:id,itemcode,description'])
            ->where('warehouse_id', $warehouseId)
            ->where('receiptno', $q)
            ->first();

        $receiptHeader = null;
        $receiptDetails = [];
        if ($receipt) {
            $receiptHeader = [
                'id' => (int)$receipt->id,
                'receiptno' => (string)$receipt->receiptno,
                'receipttype' => (string)($receipt->receipttype ?? ''),
                'receiptdate' => (string)($receipt->receiptdate ?? ''),
                'supname' => (string)($receipt->supname ?? ''),
                'status' => (string)($receipt->status ?? ''),
                'referenceno' => (string)($receipt->referenceno ?? ''),
                'documentno' => (string)($receipt->documentno ?? ''),
            ];

            $receiptDetails = $receipt->receiptDetails->map(function ($d) {
                $item = $d->itemMaster;
                return [
                    'id' => (int)$d->id,
                    'linnum' => (int)($d->linnum ?? 0),
                    'itemcode' => (string)($item?->itemcode ?? ''),
                    'description' => (string)($item?->description ?? $d->description ?? ''),
                    'qtyreceived' => round((float)($d->qtyreceived ?? 0), 2),
                    'qtyconfirmed' => round((float)($d->qtyconfirmed ?? 0), 2),
                    'qtyuom' => (string)($d->qtyuom ?? ''),
                    'total_unitweight' => round((float)($d->total_unitweight ?? 0), 2),
                ];
            })->values()->all();
        }

        $issuance = WmIssuanceHeader::query()
            ->with(['issuanceDetails.itemMaster:id,itemcode,description'])
            ->where('warehouse_id', $warehouseId)
            ->where('issuanceno', $q)
            ->first();

        $issuanceHeader = null;
        $issuanceDetails = [];
        if ($issuance) {
            $issuanceHeader = [
                'id' => (int)$issuance->id,
                'issuanceno' => (string)$issuance->issuanceno,
                'issuancetype' => (string)($issuance->issuancetype ?? ''),
                'transdate' => (string)($issuance->transdate ?? ''),
                'duedate' => (string)($issuance->duedate ?? ''),
                'cusname' => (string)($issuance->cusname ?? ''),
                'status' => (string)($issuance->status ?? ''),
                'referenceno' => (string)($issuance->referenceno ?? ''),
                'documentno' => (string)($issuance->documentno ?? ''),
            ];

            $issuanceDetails = $issuance->issuanceDetails->map(function ($d) {
                $item = $d->itemMaster;
                return [
                    'id' => (int)$d->id,
                    'linnum' => (int)($d->linnum ?? 0),
                    'itemcode' => (string)($item?->itemcode ?? ''),
                    'description' => (string)($item?->description ?? ''),
                    'qtyordered' => round((float)($d->qtyordered ?? 0), 2),
                    'qtyserved' => round((float)($d->qtyserved ?? 0), 2),
                    'qtyuom' => (string)($d->qtyuom ?? ''),
                    'total_unitweight' => round((float)($d->total_unitweight ?? 0), 2),
                ];
            })->values()->all();
        }

        return response()->json([
            'ok' => true,
            'q' => $q,
            'location' => $locations,
            'receipt' => $receiptHeader,
            'receipt_details' => $receiptDetails,
            'issuance' => $issuanceHeader,
            'issuance_details' => $issuanceDetails,
        ]);
    }

    public function reset(Request $request)
    {
        $userId = auth()->id();
        $warehouseId = auth()->user()?->warehouse_id;

        $query = WmAiChatSession::query()->where('user_id', $userId);
        if ($warehouseId) {
            $query->where('warehouse_id', $warehouseId);
        }

        $sessionIds = $query->pluck('id')->all();
        if (!empty($sessionIds)) {
            WmAiChatMessage::query()->whereIn('session_id', $sessionIds)->delete();
            WmAiArtifact::query()->whereIn('session_id', $sessionIds)->delete();
            WmAiChatSession::query()->whereIn('id', $sessionIds)->delete();
        }

        return response()->json(['ok' => true]);
    }

    public function message(Request $request)
    {
        $request->validate([
            'message' => 'required|string|max:2000',
            'session_id' => 'nullable|integer',
        ]);

        $userId = auth()->id();
        $warehouseId = auth()->user()?->warehouse_id;
        $message = trim((string)$request->input('message'));

        $sessionId = $request->input('session_id');
        $session = null;

        if ($sessionId) {
            $session = WmAiChatSession::query()
                ->where('id', $sessionId)
                ->where('user_id', $userId)
                ->first();
        }

        if (!$session) {
            $session = WmAiChatSession::create([
                'user_id' => $userId,
                'warehouse_id' => $warehouseId,
                'title' => Str::limit($message, 40, ''),
            ]);
        }

        $userMsg = $session->messages()->create([
            'role' => 'user',
            'content' => $message,
        ]);

        $reply = $this->generateReply($message, $warehouseId, $session);

        $assistantMsg = $session->messages()->create([
            'role' => 'assistant',
            'content' => (string)($reply['text'] ?? ''),
        ]);

        return response()->json([
            'session_id' => $session->id,
            'messages' => [$userMsg, $assistantMsg],
        ]);
    }

    // Helper methods to safely format dates
    private function safeDateFormat($date, string $format = 'Y-m-d'): string
    {
        if (empty($date)) {
            return '';
        }

        if ($date instanceof \DateTime || $date instanceof \Carbon\Carbon) {
            return $date->format($format);
        }

        return (string)$date;
    }

    private function safeDateTimeFormat($date, string $format = 'Y-m-d H:i:s'): string
    {
        if (empty($date)) {
            return '';
        }

        if ($date instanceof \DateTime || $date instanceof \Carbon\Carbon) {
            return $date->format($format);
        }

        return (string)$date;
    }

    // Extract helper methods
    private function extractReceiptNo(string $message): ?string
    {
        if (preg_match('/\breceipt(?:no)?\b\s*[:#]?\s*([A-Za-z0-9\-\/_\.]+)/i', $message, $m)) {
            return trim((string)$m[1]);
        }
        return null;
    }

    private function extractLabelNo(string $message): ?string
    {
        if (preg_match('/\blabel(?:no)?\b\s*[:#]?\s*([A-Za-z0-9\-\/_\.]+)/i', $message, $m)) {
            return trim((string)$m[1]);
        }
        return null;
    }

    private function extractItemCode(string $message): ?string
    {
        if (preg_match('/\bitem(?:code)?\b\s*[:#]?\s*([A-Za-z0-9\-\/_\.]+)/i', $message, $m)) {
            return trim((string)$m[1]);
        }
        return null;
    }

    private function extractLocCode(string $message): ?string
    {
        if (preg_match('/\b(loc(?:code)?|location)\b\s*[:#]?\s*([A-Za-z0-9\-\/_\.]+)/i', $message, $m)) {
            return trim((string)$m[2]);
        }
        return null;
    }

    private function extractItemCodeOnly(string $message): ?string
    {
        if (preg_match('/\bitem(?:code)?\b\s*[:#]?\s*([A-Za-z0-9\-\/_\.]+)/i', $message, $m)) {
            return trim((string)$m[1]);
        }
        return null;
    }

    private function extractUomSearch(string $message): ?string
    {
        if (preg_match('/\buom\b\s*[:#]?\s*([A-Za-z0-9\-\/_\.\s]+)/i', $message, $m)) {
            return trim((string)$m[1]);
        }
        return null;
    }

    private function extractCustomerSearch(string $message): ?string
    {
        if (preg_match('/\bcustomer\b\s*[:#]?\s*([A-Za-z0-9\-\/_\.\s]+)/i', $message, $m)) {
            return trim((string)$m[1]);
        }
        return null;
    }

    private function extractSupplierSearch(string $message): ?string
    {
        if (preg_match('/\bsupplier\b\s*[:#]?\s*([A-Za-z0-9\-\/_\.\s]+)/i', $message, $m)) {
            return trim((string)$m[1]);
        }
        return null;
    }

    private function extractTruckerSearch(string $message): ?string
    {
        if (preg_match('/\btrucker\b\s*[:#]?\s*([A-Za-z0-9\-\/_\.\s]+)/i', $message, $m)) {
            return trim((string)$m[1]);
        }
        return null;
    }

    private function extractWarehouseSearch(string $message): ?string
    {
        if (preg_match('/\bwarehouse\b\s*[:#]?\s*([A-Za-z0-9\-\/_\.\s]+)/i', $message, $m)) {
            return trim((string)$m[1]);
        }
        return null;
    }

    private function extractPrinterSearch(string $message): ?string
    {
        if (preg_match('/\bprinter\b\s*[:#]?\s*([A-Za-z0-9\-\/_\.\s]+)/i', $message, $m)) {
            return trim((string)$m[1]);
        }
        return null;
    }

    private function wantsChart(string $lowerMessage): bool
    {
        return str_contains($lowerMessage, 'chart')
            || str_contains($lowerMessage, 'graph')
            || str_contains($lowerMessage, 'plot');
    }

    private function generateReply(string $message, ?int $warehouseId, WmAiChatSession $session): array
    {
        $text = mb_strtolower($message);

        if (str_contains($text, 'help') || str_contains($text, 'what can you do')) {
            return [
                'text' => "I can help with WMS questions. Try:\n\n" .
                          "📦 INVENTORY:\n" .
                          "- inventory summary\n" .
                          "- inventory chart\n" .
                          "- inventory value chart\n" .
                          "- find inventory labelno LBL-0001\n" .
                          "- find inventory itemcode ITM003\n" .
                          "- find inventory loccode A01-01-01\n\n" .
                          "📍 LOCATIONS:\n" .
                          "- available locations\n" .
                          "- show all available locations\n" .
                          "- available rooms\n" .
                          "- find loccode A01-01-01\n\n" .
                          "📄 DOCUMENTS:\n" .
                          "- receipt RR-0001\n" .
                          "- issuance SI-0001\n" .
                          "- movement pending\n" .
                          "- movement pending label LBL-0001\n\n" .
                          "🏢 MASTER DATA:\n" .
                          "- find itemcode ITM001\n" .
                          "- find uom KG\n" .
                          "- find customer ABC Corp\n" .
                          "- find supplier XYZ Supplier\n" .
                          "- find trucker Fast Logistics\n" .
                          "- find warehouse Main Warehouse\n" .
                          "- find printer Label Printer\n\n" .
                          "📊 REPORTS:\n" .
                          "- putaway summary\n" .
                          "- putaway chart\n" .
                          "- kpi chart",
            ];
        }

        if ($this->wantsChart($text)) {
            if (!$warehouseId) {
                return [
                    'text' => "No warehouse is set on your user. Set warehouse_id first, then ask again.",
                ];
            }

            $chart = $this->buildChartArtifact($text, $warehouseId, $session);
            if (!$chart) {
                return [
                    'text' => "Tell me what you want to chart. Examples:\n- inventory chart (top 10 items)\n- putaway chart\n- kpi chart (inventory value trend)",
                ];
            }

            $artifact = WmAiArtifact::create([
                'user_id' => auth()->id(),
                'warehouse_id' => $warehouseId,
                'session_id' => $session->id,
                'type' => 'chartjs',
                'title' => $chart['title'] ?? null,
                'payload' => $chart['payload'],
            ]);

            $url = route('wms.ai.chat.chatbot') . '?artifact_id=' . $artifact->id;

            return [
                'text' => trim(($chart['summary'] ?? 'Chart created.') . "\n\nOpen chart: " . $url),
            ];
        }

        // Handle generic "find" command without specific type
        if (str_contains($text, 'find') && !str_contains($text, 'inventory')) {
            // Check what type of find it is
            if (str_contains($text, 'customer')) {
                return $this->handleCustomerSearch($message, $warehouseId);
            }

            if (str_contains($text, 'supplier')) {
                return $this->handleSupplierSearch($message, $warehouseId);
            }

            if (str_contains($text, 'trucker')) {
                return $this->handleTruckerSearch($message, $warehouseId);
            }

            if (str_contains($text, 'warehouse')) {
                return $this->handleWarehouseSearch($message, $warehouseId);
            }

            if (str_contains($text, 'printer')) {
                return $this->handlePrinterSearch($message, $warehouseId);
            }

            if (str_contains($text, 'uom') || str_contains($text, 'unit of measure')) {
                return $this->handleUomSearch($message);
            }

            if (str_contains($text, 'item') || str_contains($text, 'itemcode')) {
                return $this->handleItemMasterSearch($message, $warehouseId);
            }

            if (str_contains($text, 'loccode') || str_contains($text, 'location')) {
                return $this->handleLocationSearch($message, $warehouseId);
            }

            // If just "find" with no specific type, show help
            return [
                'text' => "Please specify what you want to find. Examples:\n" .
                          "- find itemcode ITM001\n" .
                          "- find uom KG\n" .
                          "- find loccode A01-01-01\n" .
                          "- find customer ABC Corp\n" .
                          "- find supplier XYZ Supplier\n" .
                          "- find trucker Fast Logistics\n" .
                          "- find warehouse Main Warehouse\n" .
                          "- find printer Label Printer",
            ];
        }

        if (str_contains($text, 'receipt')) {
            if (!$warehouseId) {
                return [
                    'text' => "No warehouse is set on your user. Set warehouse_id first, then ask again.",
                ];
            }

            $warehouseType = (string)(WmWarehouse::query()->whereKey($warehouseId)->value('warehouse_type') ?? '');
            $isCold = $warehouseType === 'cold';

            $receiptNo = $this->extractReceiptNo($message);
            if (!$receiptNo) {
                return [
                    'text' => "Provide a receipt no. Example:\n- receipt RR-0001",
                ];
            }

            $header = WmReceiptheader::query()
                ->with(['receiptDetails.itemMaster'])
                ->where('warehouse_id', $warehouseId)
                ->where('receiptno', $receiptNo)
                ->first();

            if (!$header) {
                return [
                    'text' => "Receipt not found: {$receiptNo}",
                ];
            }

            $lines = [];
            $lines[] = "Receipt: " . (string)$header->receiptno;
            $lines[] = "Supplier: " . (string)($header->supname ?? '');
            $lines[] = "Type: " . (string)($header->receipttype ?? '');
            $lines[] = "Date: " . $this->safeDateFormat($header->receiptdate);
            $lines[] = "Status: " . (string)($header->status ?? '');
            $lines[] = "";
            $lines[] = "Details:";

            foreach ($header->receiptDetails as $d) {
                $item = $d->itemMaster;
                $itemcode = (string)($item?->itemcode ?? '');
                $desc = (string)($item?->description ?? $d->description ?? '');
                $qty = number_format((float)($d->qtyreceived ?? 0), 2, '.', '');
                $uom = (string)($d->qtyuom ?? '');
                $line = "- {$itemcode} | {$desc} | Qty: {$qty} | UOM: {$uom}";
                if ($isCold) {
                    $weight = number_format((float)($d->total_unitweight ?? 0), 2, '.', '');
                    $line .= " | Total Weight (kg): {$weight}";
                }
                $lines[] = $line;
            }

            if ($header->receiptDetails->isEmpty()) {
                $lines[] = "- No receipt details found.";
            }

            return [
                'text' => implode("\n", $lines),
            ];
        }

        if (str_contains($text, 'available room') || str_contains($text, 'available rooms')) {
            if (!$warehouseId) {
                return [
                    'text' => "No warehouse is set on your user. Set warehouse_id first, then ask again.",
                ];
            }

            $warehouseType = (string)(WmWarehouse::query()->whereKey($warehouseId)->value('warehouse_type') ?? '');
            if ($warehouseType !== 'cold') {
                return [
                    'text' => "Available rooms is only supported for cold warehouses.",
                ];
            }

            $rooms = WmRoom::query()
                ->where('warehouse_id', $warehouseId)
                ->where('status', 'A')
                ->orderBy('code')
                ->limit(30)
                ->get(['code', 'description']);

            $lines = [];
            $lines[] = "Available rooms:";
            foreach ($rooms as $r) {
                $lines[] = "- " . (string)$r->code . " | " . (string)$r->description;
            }
            if ($rooms->isEmpty()) {
                $lines[] = "- No active rooms found.";
            }

            return [
                'text' => implode("\n", $lines),
            ];
        }

        if (
            str_contains($text, 'show all available location')
            || str_contains($text, 'show all available locations')
            || str_contains($text, 'available location')
            || str_contains($text, 'available locations')
        ) {
            if (!$warehouseId) {
                return [
                    'text' => "No warehouse is set on your user. Set warehouse_id first, then ask again.",
                ];
            }

            $showAll = str_contains($text, 'show all available location') || str_contains($text, 'show all available locations');

            $locationTable = (new ViewWmLocation())->getTable();

            $inventoryCounts = DB::table('wm_inventory')
                ->select('location_id', DB::raw('COUNT(DISTINCT label_id) AS inventory_count'))
                ->groupBy('location_id');

            $movementCounts = DB::table('wm_movement AS mov')
                ->join('wm_inventory AS inv', 'inv.id', '=', 'mov.inventory_id')
                ->where('mov.status', 'O')
                ->select(DB::raw('mov.locationto_id AS location_id'), DB::raw('COUNT(DISTINCT inv.label_id) AS movement_count'))
                ->groupBy('mov.locationto_id');

            $baseQuery = ViewWmLocation::query()
                ->leftJoinSub($inventoryCounts, 'inv_counts', function ($join) use ($locationTable) {
                    $join->on($locationTable . '.id', '=', 'inv_counts.location_id');
                })
                ->leftJoinSub($movementCounts, 'mov_counts', function ($join) use ($locationTable) {
                    $join->on($locationTable . '.id', '=', 'mov_counts.location_id');
                })
                ->where($locationTable . '.warehouse_id', $warehouseId)
                ->where($locationTable . '.isactive', 1)
                ->whereNotIn($locationTable . '.locationtype', ['RECEIVING', 'SHIPPING'])
                ->whereRaw('(COALESCE(' . $locationTable . '.batchcapacity, 0) - (COALESCE(inv_counts.inventory_count, 0) + COALESCE(mov_counts.movement_count, 0))) > 0')
                ->select([
                    $locationTable . '.*',
                    DB::raw('COALESCE(inv_counts.inventory_count, 0) AS inventory_count'),
                    DB::raw('COALESCE(mov_counts.movement_count, 0) AS movement_count'),
                ])
                ->orderBy($locationTable . '.loccode');

            $total = null;
            $limit = $showAll ? 500 : 30;
            if ($showAll) {
                $total = (clone $baseQuery)->count();
            }

            $rows = $baseQuery->limit($limit)->get();

            $lines = [];
            if ($showAll) {
                $lines[] = "Show all available locations:";
                if ($total !== null && $total > $limit) {
                    $lines[] = "Showing first {$limit} of {$total}.";
                }
            } else {
                $lines[] = "Available locations (top {$limit}):";
            }
            foreach ($rows as $loc) {
                $utilized = (int)($loc->inventory_count ?? 0) + (int)($loc->movement_count ?? 0);
                $available = (int)($loc->batchcapacity ?? 0) - $utilized;
                if ($available < 0) $available = 0;
                $lines[] = "- " . (string)$loc->loccode . " | " . (string)$loc->locationtype . " | Available: {$available}";
            }

            if ($rows->isEmpty()) {
                $lines[] = "- No available locations found.";
            }

            return [
                'text' => implode("\n", $lines),
            ];
        }

       if (str_contains($text, 'movementpending') || str_contains($text, 'movement pending') || str_contains($text, 'pending movement') || str_contains($text, 'pending movements')) {
    if (!$warehouseId) {
        return [
            'text' => "No warehouse is set on your user. Set warehouse_id first, then ask again.",
        ];
    }

    try {
        $labelNo = $this->extractLabelNo($message);

        // Check if the view exists
        if (!Schema::hasTable('view_wm_movementpending')) {
            return [
                'text' => "Movement pending view (view_wm_movementpending) does not exist. Please contact your database administrator.",
            ];
        }

        $query = ViewWmMovementpending::query()
            ->where('warehouse_id', $warehouseId)
            ->orderByDesc('id');

        if ($labelNo) {
            $query->where('labelno', $labelNo);
        }

        $rows = $query
            ->limit(20)
            ->get([
                'labelno',
                'itemcode',
                'description',
                'moveqty',
                'moveuom',
                'locationfrom_code',
                'locationfrom_type',
                'locationto_code',
                'locationto_type',
                'movementcode',
                'transactionno',
                'transactiontype',
                'transactiondate',
            ]);

        $lines = [];

        if ($labelNo) {
            $lines[] = "📋 Movement Pending for Label: {$labelNo}";
        } else {
            $lines[] = "📋 Movement Pending (Top 20)";
        }
        $lines[] = "";

        if ($rows->isEmpty()) {
            $lines[] = "ℹ️ No movement pending rows found.";
            if ($labelNo) {
                $lines[] = "No pending movements found for label: {$labelNo}";
            } else {
                $lines[] = "No pending movements found in the system.";
            }
        } else {
            foreach ($rows as $r) {
                $row = "Label: {$r->labelno}";
                $row .= " | Item: {$r->itemcode}";
                $row .= " | Description: " . substr((string)$r->description, 0, 30);
                $row .= " | Qty: " . number_format((float)$r->moveqty, 2) . " {$r->moveuom}";
                $row .= " | From: {$r->locationfrom_code} ({$r->locationfrom_type})";
                $row .= " | To: {$r->locationto_code} ({$r->locationto_type})";
                $row .= " | Type: {$r->movementcode}";
                $row .= " | Transaction: {$r->transactionno} ({$r->transactiontype})";
                $row .= " | Date: " . $this->safeDateFormat($r->transactiondate);

                $lines[] = $row;
            }

            if (count($rows) >= 20) {
                $lines[] = "";
                $lines[] = "⚠️ Showing first 20 records. Use more specific criteria to narrow results.";
            }
        }

        return [
            'text' => implode("\n", $lines),
        ];

    } catch (\Exception $e) {
        // Log the error for debugging
        \Log::error('Movement pending query failed: ' . $e->getMessage());

        return [
            'text' => "Unable to retrieve movement pending data. Error: " . $e->getMessage(),
        ];
    }
}

        // Inventory Search
        if (
            str_contains($text, 'find inventory')
            || str_contains($text, 'search inventory')
            || str_contains($text, 'inventory search')
            || str_contains($text, 'labelno')
            || str_contains($text, 'itemcode')
            || str_contains($text, 'item code')
            || str_contains($text, 'loccode')
            || str_contains($text, 'loc code')
            || str_contains($text, 'location ')
        ) {
            if (!$warehouseId) {
                return [
                    'text' => "No warehouse is set on your user. Set warehouse_id first, then ask again.",
                ];
            }

            $labelNo = $this->extractLabelNo($message);
            $itemCode = $this->extractItemCode($message);
            $locCode = $this->extractLocCode($message);

            if (!$labelNo && !$itemCode && !$locCode) {
                return [
                    'text' => "Find inventory examples:\n- find inventory labelno LBL-0001\n- find inventory itemcode ITM003\n- find inventory loccode B16-01-03",
                ];
            }

            $warehouseType = (string)(WmWarehouse::query()->whereKey($warehouseId)->value('warehouse_type') ?? '');
            $isCold = $warehouseType === 'cold';

            $table = (new ViewWmInventoryrecord())->getTable();
            $select = [
                'inventory_id',
                'warehouse_id',
                'labelno',
                'location_id',
                'loccode',
                'locationtype',
                'labeltype',
                'itemcode',
                'description',
                'quantityuom',
                'lotnum',
                'quantity',
                'manufacturingdate',
                'expirydate',
                'freshness',
                'status',
                'createdby',
                'created_at',
                'referenceno',
                'receipttype',
                'receiptdate',
                'supname',
                'issuanceno',
                'issuancetype',
                'cusname',
                'islock',
                'countmovementpending',
                'qtymovementpending',
                'issuanceheader_id',
                'receiptheader_id',
                'restriction',
                'daystoexpiry',
                'expirymonth',
                'expiryday',
            ];

            if ($isCold && \Illuminate\Support\Facades\DB::getSchemaBuilder()->hasColumn($table, 'total_unitweight')) {
                $select[] = 'total_unitweight';
            }

            $baseQuery = ViewWmInventoryrecord::query()->where('warehouse_id', $warehouseId);

            if ($labelNo) {
                $baseQuery->where('labelno', $labelNo);
            } elseif ($locCode) {
                $baseQuery->where('loccode', $locCode);
            } elseif ($itemCode) {
                $baseQuery->where('itemcode', $itemCode);
            }

            $totalBeforeFilter = (clone $baseQuery)->count();

            $query = $baseQuery;
            $appliedStFilter = false;
            if (Schema::hasTable('view_wm_movementpending')) {
                $appliedStFilter = true;
                $query = $query->whereNotExists(function ($q) {
                    $q->select(DB::raw(1))
                        ->from('view_wm_movementpending')
                        ->whereColumn('view_wm_movementpending.inventory_id', 'view_wm_inventoryrecord.inventory_id')
                        ->where('view_wm_movementpending.movementcode', 'ST');
                });
            }

            $rows = $query->orderBy('inventory_id', 'desc')->limit(50)->get($select);

            $lines = [];

            // Header for the search
            if ($labelNo) {
                $lines[] = "📦 Find inventory (Label: {$labelNo})";
            } elseif ($locCode) {
                $lines[] = "📦 Find inventory (Location: {$locCode})";
            } else {
                $lines[] = "📦 Find inventory (Item: {$itemCode})";
            }
            $lines[] = "";

            if ($rows->isNotEmpty()) {
                $first = $rows->first();
                $pendingCount = (int)($first?->countmovementpending ?? 0);
                $pendingQty = number_format((float)($first?->qtymovementpending ?? 0), 2, '.', '');
                if ($pendingCount > 0) {
                    $lines[] = "⚠️ Movement Pending: {$pendingCount} | Pending Qty: {$pendingQty}";
                    $lines[] = "";
                }
            }

            if ($rows->isEmpty()) {
                if ($appliedStFilter && $totalBeforeFilter > 0) {
                    $lines[] = "- Found inventory, but excluded because it has pending Stock Transfer (ST).";
                } else {
                    $lines[] = "- No inventory rows found.";
                }
                return ['text' => implode("\n", $lines)];
            }

            // Build compact horizontal table
            foreach ($rows as $index => $r) {
                $qty = number_format((float)($r->quantity ?? 0), 2, '.', '');
                $uom = (string)($r->quantityuom ?? '');
                $freshness = number_format((float)($r->freshness ?? 0), 2, '.', '');
                $createdAt = $this->safeDateTimeFormat($r->created_at);
                $mfg = $this->safeDateFormat($r->manufacturingdate);
                $exp = $this->safeDateFormat($r->expirydate);

                // Build the compact row
                $row = "Inv: {$r->inventory_id}";
                $row .= " | {$r->itemcode}";
                $row .= " | {$r->description}";
                $row .= " | Qty: {$qty}";
                $row .= " | UOM: {$uom}";

                if ($isCold && isset($r->total_unitweight)) {
                    $weight = number_format((float)($r->total_unitweight ?? 0), 2, '.', '');
                    $row .= " | Total Wt: {$weight}kg";
                }

                $row .= " | Lot: {$r->lotnum}";
                $row .= " | MFG: {$mfg}";
                $row .= " | EXP: {$exp}";
                $row .= " | Freshness: {$freshness}%";
                $row .= " | Loc: {$r->loccode} ({$r->locationtype})";
                $row .= " | Status: {$r->status}";

                if (!empty($r->receipttype) || !empty($r->receiptdate) || !empty($r->supname)) {
                    $receiptDate = $this->safeDateFormat($r->receiptdate);
                    $row .= " | Receipt: {$r->receipttype} {$receiptDate} {$r->supname}";
                }

                if (!empty($r->issuanceno) || !empty($r->issuancetype) || !empty($r->cusname)) {
                    $row .= " | Issuance: {$r->issuanceno} {$r->issuancetype} {$r->cusname}";
                }

                if (!empty($r->restriction) || !empty($r->daystoexpiry)) {
                    $days = (string)($r->daystoexpiry ?? '');
                    $month = (string)($r->expirymonth ?? '');
                    $day = (string)($r->expiryday ?? '');
                    $row .= " | Restriction: {$r->restriction} | DaysToExpiry: {$days} | Expiry: {$month}-{$day}";
                }

                $row .= " | Ref: {$r->referenceno}";
                $row .= " | Lock: " . ((int)($r->islock ?? 0) ? 'Yes' : 'No');
                $row .= " | By: {$r->createdby}";
                $row .= " | At: {$createdAt}";

                $lines[] = $row;

                // Add a separator between records for better readability
                if ($index < count($rows) - 1) {
                    $lines[] = "";
                }
            }

            // Add summary
            if (count($rows) > 1) {
                $lines[] = "";
                $lines[] = "📊 Total records found: " . count($rows);
            }

            return [
                'text' => implode("\n", $lines),
            ];
        }

        if (str_contains($text, 'inventory') || str_contains($text, 'stock') || str_contains($text, 'viewwminventory')) {
            if (!$warehouseId) {
                return [
                    'text' => "No warehouse is set on your user. Set warehouse_id first, then ask again.",
                ];
            }

            $summary = ViewWmInventoryrecord::query()
                ->where('warehouse_id', $warehouseId)
                ->select(
                    DB::raw('COUNT(*) as record_count'),
                    DB::raw('COUNT(DISTINCT itemcode) as sku_count'),
                    DB::raw('SUM(CAST(quantity AS DECIMAL(18,2))) as qty_total')
                )
                ->first();

            $topItems = ViewWmInventoryrecord::query()
                ->where('warehouse_id', $warehouseId)
                ->select([
                    'itemcode',
                    'description',
                    DB::raw('SUM(CAST(quantity AS DECIMAL(18,2))) as qty'),
                ])
                ->groupBy('itemcode', 'description')
                ->orderByDesc('qty')
                ->limit(10)
                ->get();

            $warehouse = WmWarehouse::query()
                ->select(['code', 'description'])
                ->whereKey($warehouseId)
                ->first();

            $warehouseLabel = $warehouse
                ? trim((string)$warehouse->code . ' - ' . (string)$warehouse->description, " \t\n\r\0\x0B-")
                : (string)$warehouseId;

            $lines = [];
            $lines[] = "Inventory summary (Warehouse: {$warehouseLabel})";
            $lines[] = "Records: " . ((int)($summary?->record_count ?? 0));
            $lines[] = "SKU: " . ((int)($summary?->sku_count ?? 0));
            $lines[] = "Total Qty: " . ((string)($summary?->qty_total ?? 0));
            $lines[] = "";
            $lines[] = "Top items:";

            foreach ($topItems as $row) {
                $code = (string)$row->itemcode;
                $desc = (string)$row->description;
                $qty = (string)$row->qty;
                $lines[] = "- {$code} | {$desc} | Qty: {$qty}";
            }

            if ($topItems->isEmpty()) {
                $lines[] = "- No inventory rows found.";
            }

            return [
                'text' => implode("\n", $lines),
            ];
        }

        if (str_contains($text, 'putaway')) {
            if (!$warehouseId) {
                return [
                    'text' => "No warehouse is set on your user. Set warehouse_id first, then ask again.",
                ];
            }

            $summary = ViewWmInventoryrecord::query()
                ->putawaySummary($warehouseId)
                ->first();

            $itemCount = (int)($summary?->item_count ?? 0);
            $uniqueItems = (int)($summary?->unique_items ?? 0);
            $totalQty = (string)($summary?->total_quantity ?? 0);

            return [
                'text' => "Putaway summary (RECEIVING, pending PA)\nItems: {$itemCount}\nUnique SKU: {$uniqueItems}\nTotal Qty: {$totalQty}",
            ];
        }

        $llmReply = $this->askLocalLlm($message, $warehouseId);
        if ($llmReply) {
            return ['text' => $llmReply];
        }

        return [
            'text' => "Ask me about inventory, putaway, KPI, locations, receipts, or issuance. Type 'help' for examples.",
        ];
    }

    // Handler Methods for Find Commands
    private function handleCustomerSearch(string $message, ?int $warehouseId): array
    {
        $searchTerm = $this->extractCustomerSearch($message);

        if (!$searchTerm) {
            return [
                'text' => "Find customer examples:\n- find customer ABC Corp\n- find customer CUS001\n- customer XYZ Company",
            ];
        }

        $customers = WmCustomer::query()
            ->where(function($q) use ($searchTerm) {
                $q->where('cuscode', 'like', '%' . $searchTerm . '%')
                  ->orWhere('cusname', 'like', '%' . $searchTerm . '%');
            })
            ->orderBy('cusname')
            ->limit(20)
            ->get();

        if ($customers->isEmpty()) {
            return [
                'text' => "No customer found for: {$searchTerm}",
            ];
        }

        $lines = [];
        $lines[] = "🏢 Find Customer (Search: {$searchTerm})";
        $lines[] = "";

        foreach ($customers as $index => $cust) {
            $row = "Code: {$cust->cuscode}";
            $row .= " | Name: {$cust->cusname}";
            $row .= " | Status: " . ($cust->status === 'A' ? 'Active' : 'Inactive');
            $row .= " | Lead Time: {$cust->leadtime} days";
            $row .= " | Stock Freshness: {$cust->stockfreshness}%";
            $row .= " | Created: " . $this->safeDateTimeFormat($cust->createdate);
            $row .= " | By: {$cust->createdby}";

            $lines[] = $row;

            if ($index < count($customers) - 1) {
                $lines[] = "";
            }
        }

        if (count($customers) > 1) {
            $lines[] = "";
            $lines[] = "📊 Total customers found: " . count($customers);
        }

        return ['text' => implode("\n", $lines)];
    }

    private function handleSupplierSearch(string $message, ?int $warehouseId): array
    {
        $searchTerm = $this->extractSupplierSearch($message);

        if (!$searchTerm) {
            return [
                'text' => "Find supplier examples:\n- find supplier ABC Supplier\n- find supplier SUP001\n- supplier XYZ Trading",
            ];
        }

        $suppliers = WmSupplier::query()
            ->where(function($q) use ($searchTerm) {
                $q->where('supcode', 'like', '%' . $searchTerm . '%')
                  ->orWhere('supname', 'like', '%' . $searchTerm . '%');
            })
            ->when($warehouseId, function($q) use ($warehouseId) {
                $q->where('warehouse_id', $warehouseId);
            })
            ->orderBy('supname')
            ->limit(20)
            ->get();

        if ($suppliers->isEmpty()) {
            return [
                'text' => "No supplier found for: {$searchTerm}",
            ];
        }

        $lines = [];
        $lines[] = "🏭 Find Supplier (Search: {$searchTerm})";
        $lines[] = "";

        foreach ($suppliers as $index => $sup) {
            $row = "Code: {$sup->supcode}";
            $row .= " | Name: {$sup->supname}";
            $row .= " | Status: " . ($sup->isactive ? 'Active' : 'Inactive');
            $row .= " | Created: " . $this->safeDateTimeFormat($sup->createdate);
            $row .= " | By: {$sup->createdby}";

            $lines[] = $row;

            if ($index < count($suppliers) - 1) {
                $lines[] = "";
            }
        }

        if (count($suppliers) > 1) {
            $lines[] = "";
            $lines[] = "📊 Total suppliers found: " . count($suppliers);
        }

        return ['text' => implode("\n", $lines)];
    }

    private function handlePrinterSearch(string $message, ?int $warehouseId): array
    {
        $searchTerm = $this->extractPrinterSearch($message);

        if (!$searchTerm) {
            return [
                'text' => "Find printer examples:\n- find printer Label Printer\n- find printer PRN001\n- printer Zebra",
            ];
        }

        $printers = WmPrinter::query()
            ->where(function($q) use ($searchTerm) {
                $q->where('printer_name', 'like', '%' . $searchTerm . '%')
                  ->orWhere('address', 'like', '%' . $searchTerm . '%')
                  ->orWhere('email', 'like', '%' . $searchTerm . '%');
            })
            ->orderBy('printer_name')
            ->limit(20)
            ->get();

        if ($printers->isEmpty()) {
            return [
                'text' => "No printer found for: {$searchTerm}",
            ];
        }

        $lines = [];
        $lines[] = "🖨️ Find Printer (Search: {$searchTerm})";
        $lines[] = "";

        foreach ($printers as $index => $prn) {
            $row = "Name: {$prn->printer_name}";
            $row .= " | Address: {$prn->address}";
            $row .= " | Phone: {$prn->phone}";
            $row .= " | Email: {$prn->email}";
            $row .= " | Status: " . ($prn->isactive ? 'Active' : 'Inactive');
            $row .= " | Created: " . $this->safeDateTimeFormat($prn->created_at);
            $row .= " | By: {$prn->createdby}";

            $lines[] = $row;

            if ($index < count($printers) - 1) {
                $lines[] = "";
            }
        }

        if (count($printers) > 1) {
            $lines[] = "";
            $lines[] = "📊 Total printers found: " . count($printers);
        }

        return ['text' => implode("\n", $lines)];
    }

    private function handleLocationSearch(string $message, ?int $warehouseId): array
    {
        $locCode = $this->extractLocCode($message);

        if (!$locCode) {
            return [
                'text' => "Find location examples:\n- find loccode A01-01-01\n- find location B16-02-03\n- location RECV01",
            ];
        }

        $locations = WmLocation::query()
            ->with(['room:id,code,description'])
            ->where('warehouse_id', $warehouseId)
            ->where('isactive', 1)
            ->where(function($q) use ($locCode) {
                $q->where('loccode', 'like', '%' . $locCode . '%')
                  ->orWhere('description', 'like', '%' . $locCode . '%');
            })
            ->orderBy('loccode')
            ->limit(20)
            ->get();

        if ($locations->isEmpty()) {
            return [
                'text' => "No location found for: {$locCode}",
            ];
        }

        $lines = [];
        $lines[] = "📍 Find Location (Search: {$locCode})";
        $lines[] = "";

        foreach ($locations as $index => $loc) {
            $row = "LocCode: {$loc->loccode}";
            $row .= " | Type: {$loc->locationtype}";
            $row .= " | Description: " . ($loc->description ?? 'N/A');
            $row .= " | Room: " . ($loc->room?->code ?? 'N/A') . " - " . ($loc->room?->description ?? '');
            $row .= " | Capacity: {$loc->batchcapacity}";
            $row .= " | Group: {$loc->locationgroup}";
            $row .= " | ABC: {$loc->abccode}";
            $row .= " | Drive Zone: {$loc->drivezone}";
            $row .= " | LockIn: " . ($loc->islockin ? 'Yes' : 'No');
            $row .= " | LockOut: " . ($loc->islockout ? 'Yes' : 'No');
            $row .= " | Overflow: " . ($loc->isoverflow ? 'Yes' : 'No');
            $row .= " | Virtual: " . ($loc->isvirtual ? 'Yes' : 'No');

            $lines[] = $row;

            if ($index < count($locations) - 1) {
                $lines[] = "";
            }
        }

        if (count($locations) > 1) {
            $lines[] = "";
            $lines[] = "📊 Total locations found: " . count($locations);
        }

        return ['text' => implode("\n", $lines)];
    }

    private function handleWarehouseSearch(string $message, ?int $warehouseId): array
    {
        $searchTerm = $this->extractWarehouseSearch($message);

        if (!$searchTerm) {
            return [
                'text' => "Find warehouse examples:\n- find warehouse Main Warehouse\n- find warehouse WH001\n- warehouse Cold Storage",
            ];
        }

        $warehouses = WmWarehouse::query()
            ->where(function($q) use ($searchTerm) {
                $q->where('code', 'like', '%' . $searchTerm . '%')
                  ->orWhere('description', 'like', '%' . $searchTerm . '%')
                  ->orWhere('address', 'like', '%' . $searchTerm . '%');
            })
            ->orderBy('code')
            ->limit(20)
            ->get();

        if ($warehouses->isEmpty()) {
            return [
                'text' => "No warehouse found for: {$searchTerm}",
            ];
        }

        $lines = [];
        $lines[] = "🏪 Find Warehouse (Search: {$searchTerm})";
        $lines[] = "";

        foreach ($warehouses as $index => $wh) {
            $row = "Code: {$wh->code}";
            $row .= " | Name: {$wh->description}";
            $row .= " | Type: {$wh->warehouse_type}";
            $row .= " | Status: " . ($wh->isactive ? 'Active' : 'Inactive');
            $row .= " | Address: " . ($wh->address ?? 'N/A');
            $row .= " | Phone: {$wh->phone}";
            $row .= " | Email: {$wh->email}";
            $row .= " | Created: " . $this->safeDateTimeFormat($wh->created_at);
            $row .= " | By: {$wh->createdby}";

            $lines[] = $row;

            if ($index < count($warehouses) - 1) {
                $lines[] = "";
            }
        }

        if (count($warehouses) > 1) {
            $lines[] = "";
            $lines[] = "📊 Total warehouses found: " . count($warehouses);
        }

        return ['text' => implode("\n", $lines)];
    }

    private function handleTruckerSearch(string $message, ?int $warehouseId): array
    {
        $searchTerm = $this->extractTruckerSearch($message);

        if (!$searchTerm) {
            return [
                'text' => "Find trucker examples:\n- find trucker Fast Logistics\n- find trucker TRK001\n- trucker XYZ Transport",
            ];
        }

        $truckers = DB::table('wm_trucker')
            ->where(function($q) use ($searchTerm) {
                $q->where('trucker_code', 'like', '%' . $searchTerm . '%')
                  ->orWhere('trucker_name', 'like', '%' . $searchTerm . '%')
                  ->orWhere('plate_number', 'like', '%' . $searchTerm . '%');
            })
            ->when($warehouseId, function($q) use ($warehouseId) {
                $q->where('warehouse_id', $warehouseId);
            })
            ->orderBy('trucker_name')
            ->limit(20)
            ->get();

        if ($truckers->isEmpty()) {
            return [
                'text' => "No trucker found for: {$searchTerm}",
            ];
        }

        $lines = [];
        $lines[] = "🚚 Find Trucker (Search: {$searchTerm})";
        $lines[] = "";

        foreach ($truckers as $index => $trk) {
            $row = "Code: {$trk->trucker_code}";
            $row .= " | Name: {$trk->trucker_name}";
            $row .= " | License: {$trk->license_number}";
            $row .= " | Plate: {$trk->plate_number}";
            $row .= " | Status: " . ($trk->status === 'A' ? 'Active' : 'Inactive');
            $row .= " | Contact: {$trk->contact_person}";
            $row .= " | Phone: {$trk->phone}";

            $lines[] = $row;

            if ($index < count($truckers) - 1) {
                $lines[] = "";
            }
        }

        if (count($truckers) > 1) {
            $lines[] = "";
            $lines[] = "📊 Total truckers found: " . count($truckers);
        }

        return ['text' => implode("\n", $lines)];
    }

    private function handleItemMasterSearch(string $message, ?int $warehouseId): array
    {
        $itemCode = $this->extractItemCodeOnly($message);

        if (!$itemCode) {
            return [
                'text' => "Find item examples:\n- find itemcode ITM003\n- find item TUNA\n- item master ITM003",
            ];
        }

        $items = WmItemmaster::query()
            ->where(function($q) use ($itemCode) {
                $q->where('itemcode', 'like', '%' . $itemCode . '%')
                  ->orWhere('description', 'like', '%' . $itemCode . '%')
                  ->orWhere('referencecode', 'like', '%' . $itemCode . '%');
            })
            ->when($warehouseId, function($q) use ($warehouseId) {
                $q->where('warehouse_id', $warehouseId);
            })
            ->orderBy('itemcode')
            ->limit(20)
            ->get();

        if ($items->isEmpty()) {
            return [
                'text' => "No item found for: {$itemCode}",
            ];
        }

        $lines = [];

        if (count($items) === 1) {
            $lines[] = "📦 Find Item Master (Item Code: {$itemCode})";
            $lines[] = "";
            $item = $items->first();

            $row = "ItemCode: {$item->itemcode}";
            $row .= " | Description: {$item->description}";
            if ($item->shortdesc) {
                $row .= " | Short Desc: {$item->shortdesc}";
            }
            $row .= " | Type: {$item->type}";
            $row .= " | ABC: {$item->abccode}";
            $row .= " | Status: " . ($item->status === 'A' ? 'Active' : 'Inactive');
            $row .= " | shelflife: {$item->shelflife}";
            $row .= " | shelflifeunit: {$item->shelflifeunit}";
            $row .= " | Handling Unit: {$item->handlingunit}";
            $row .= " | salvagedays: " . ($item->salvagedays === 'D' ? 'Days' : 'Month');
            $row .= " | l: " .($item->salvagedays === 'M' ? 'Manufacturedate' : 'Expirydate');
            $row .= " | lotformatdate: {$item->lotformatdate}";
            $row .= " | Batch Finder strategy: {$item->batchfinderstrategy}";
            $row .= " | Unit Cost: " . number_format((float)($item->unitcost ?? 0), 2);
            $row .= " | Unit Weight: " . number_format((float)($item->unitweight ?? 0), 2) . "kg";
            $row .= " | Created: " . $this->safeDateTimeFormat($item->createdate);

            $lines[] = $row;
        } else {
            $lines[] = "📦 Find Item Master (Search: {$itemCode}) - Multiple matches found";
            $lines[] = "";

            foreach ($items as $index => $item) {
                $row = "ItemCode: {$item->itemcode}";
                $row .= " | Description: " . substr($item->description, 0, 30);
                $row .= " | Type: {$item->type}";
                $row .= " | Status: " . ($item->status === 'A' ? 'Active' : 'Inactive');
                $row .= " | UOM: {$item->handlingunit}";
                $row .= " | Unit Cost: " . number_format((float)($item->unitcost ?? 0), 2);

                $lines[] = $row;

                if ($index < count($items) - 1) {
                    $lines[] = "";
                }
            }

            $lines[] = "";
            $lines[] = "📊 Total items found: " . count($items);
        }

        return ['text' => implode("\n", $lines)];
    }

    private function handleUomSearch(string $message): array
    {
        $searchTerm = $this->extractUomSearch($message);

        if (!$searchTerm) {
            return [
                'text' => "Find UOM examples:\n- find uom KG\n- find uom BOX\n- find unit of measure PALLET",
            ];
        }

        $uomResults = WmUnitofmeasure::query()
            ->where(function($q) use ($searchTerm) {
                $q->where('shortname', 'like', '%' . $searchTerm . '%')
                  ->orWhere('longname', 'like', '%' . $searchTerm . '%');
            })
            ->orderBy('shortname')
            ->limit(20)
            ->get();

        if ($uomResults->isEmpty()) {
            return [
                'text' => "No UOM found for: {$searchTerm}",
            ];
        }

        $lines = [];
        $lines[] = "📏 Find Unit of Measure (Search: {$searchTerm})";
        $lines[] = "";

        foreach ($uomResults as $index => $uom) {
            $row = "ShortName: {$uom->shortname}";
            $row .= " | LongName: {$uom->longname}";
            $row .= " | Type: {$uom->uomtype}";
            $row .= " | Status: " . ($uom->isactive ? 'Active' : 'Inactive');
            $row .= " | Created: " . $this->safeDateTimeFormat($uom->createdate);
            $row .= " | By: {$uom->createdby}";

            $lines[] = $row;

            if ($index < count($uomResults) - 1) {
                $lines[] = "";
            }
        }

        if (count($uomResults) > 1) {
            $lines[] = "";
            $lines[] = "📊 Total UOM records found: " . count($uomResults);
        }

        return ['text' => implode("\n", $lines)];
    }

    private function buildChartArtifact(string $lowerMessage, int $warehouseId, WmAiChatSession $session): ?array
    {
        if (str_contains($lowerMessage, 'kpi') || str_contains($lowerMessage, 'inventory value') || str_contains($lowerMessage, 'inventoryvalue')) {
            $rows = WmWarehouseKpi::query()
                ->forWarehouse($warehouseId)
                ->orderBy('kpi_date', 'asc')
                ->limit(30)
                ->get(['kpi_date', 'total_inventory_value']);

            $labels = $rows->map(fn ($r) => (string)$r->kpi_date)->values()->all();
            $values = $rows->map(fn ($r) => (float)($r->total_inventory_value ?? 0))->values()->all();

            return [
                'title' => 'KPI: Inventory Value (Last 30)',
                'summary' => 'Generated KPI chart for inventory value trend.',
                'payload' => $this->chartJsConfig('line', $labels, [
                    [
                        'label' => 'Total Inventory Value',
                        'data' => $values,
                        'borderColor' => '#4F46E5',
                        'backgroundColor' => 'rgba(79,70,229,0.15)',
                        'tension' => 0.25,
                        'fill' => true,
                    ],
                ]),
            ];
        }

        if (str_contains($lowerMessage, 'putaway')) {
            $topItems = ViewWmInventoryrecord::query()
                ->putawayItems($warehouseId)
                ->select([
                    'itemcode',
                    DB::raw('SUM(CAST(quantity AS DECIMAL(18,2))) as qty'),
                ])
                ->groupBy('itemcode')
                ->orderByDesc('qty')
                ->limit(10)
                ->get();

            $labels = $topItems->map(fn ($r) => (string)$r->itemcode)->values()->all();
            $values = $topItems->map(fn ($r) => (float)($r->qty ?? 0))->values()->all();

            return [
                'title' => 'Putaway Pending (Top 10 SKU)',
                'summary' => 'Generated putaway pending chart (RECEIVING, pending PA).',
                'payload' => $this->chartJsConfig('bar', $labels, [
                    [
                        'label' => 'Qty Pending',
                        'data' => $values,
                        'backgroundColor' => '#0EA5E9',
                        'borderColor' => '#0284C7',
                        'borderWidth' => 1,
                    ],
                ]),
            ];
        }

        if (str_contains($lowerMessage, 'inventory') || str_contains($lowerMessage, 'stock')) {
            $topItems = ViewWmInventoryrecord::query()
                ->where('warehouse_id', $warehouseId)
                ->select([
                    'itemcode',
                    DB::raw('SUM(CAST(quantity AS DECIMAL(18,2))) as qty'),
                ])
                ->groupBy('itemcode')
                ->orderByDesc('qty')
                ->limit(10)
                ->get();

            $labels = $topItems->map(fn ($r) => (string)$r->itemcode)->values()->all();
            $values = $topItems->map(fn ($r) => (float)($r->qty ?? 0))->values()->all();

            return [
                'title' => 'Inventory (Top 10 SKU)',
                'summary' => 'Generated inventory chart (top 10 items by quantity).',
                'payload' => $this->chartJsConfig('bar', $labels, [
                    [
                        'label' => 'Qty',
                        'data' => $values,
                        'backgroundColor' => '#4F46E5',
                        'borderColor' => '#4338CA',
                        'borderWidth' => 1,
                    ],
                ]),
            ];
        }

        return null;
    }

    private function chartJsConfig(string $type, array $labels, array $datasets): array
    {
        return [
            'type' => $type,
            'data' => [
                'labels' => $labels,
                'datasets' => $datasets,
            ],
            'options' => [
                'responsive' => true,
                'maintainAspectRatio' => false,
                'plugins' => [
                    'legend' => [
                        'display' => true,
                    ],
                ],
                'scales' => [
                    'y' => [
                        'beginAtZero' => true,
                    ],
                ],
            ],
        ];
    }

    private function askLocalLlm(string $message, ?int $warehouseId): ?string
    {
        $baseUrl = rtrim((string)env('AI_LLM_BASE_URL', ''), '/');
        $model = (string)env('AI_LLM_MODEL', '');
        $provider = (string)env('AI_LLM_PROVIDER', 'ollama');

        if ($baseUrl === '' || $model === '') {
            return null;
        }

        $context = $this->buildWarehouseContext($warehouseId);
        $system = "You are an offline WMS assistant running locally. Answer based on the provided warehouse context and general WMS knowledge. If data is missing, ask a specific follow-up. Do not mention internet or external services.";

        try {
            if ($provider === 'ollama') {
                $res = Http::timeout(120)->post($baseUrl . '/api/generate', [
                    'model' => $model,
                    'prompt' => $system . "\n\nWarehouse context (JSON):\n" . json_encode($context) . "\n\nUser:\n" . $message . "\n\nAssistant:",
                    'stream' => false,
                ]);

                if (!$res->ok()) return null;

                $data = $res->json();
                $out = trim((string)($data['response'] ?? ''));
                return $out !== '' ? $out : null;
            }

            if ($provider === 'llamacpp') {
                $res = Http::timeout(120)->post($baseUrl . '/completion', [
                    'prompt' => $system . "\n\nWarehouse context (JSON):\n" . json_encode($context) . "\n\nUser:\n" . $message . "\n\nAssistant:",
                    'temperature' => 0.2,
                    'n_predict' => 256,
                ]);

                if (!$res->ok()) return null;

                $data = $res->json();
                $out = trim((string)($data['content'] ?? $data['completion'] ?? ''));
                return $out !== '' ? $out : null;
            }
        } catch (\Throwable $e) {
            return null;
        }

        return null;
    }

    private function buildWarehouseContext(?int $warehouseId): array
    {
        if (!$warehouseId) {
            return [
                'warehouse_id' => null,
            ];
        }

        $inventorySummary = ViewWmInventoryrecord::query()
            ->where('warehouse_id', $warehouseId)
            ->select(
                DB::raw('COUNT(*) as record_count'),
                DB::raw('COUNT(DISTINCT itemcode) as sku_count'),
                DB::raw('SUM(CAST(quantity AS DECIMAL(18,2))) as qty_total')
            )
            ->first();

        $putawaySummary = ViewWmInventoryrecord::query()
            ->putawaySummary($warehouseId)
            ->first();

        $latestKpi = WmWarehouseKpi::getLatestKpi($warehouseId);

        return [
            'warehouse_id' => $warehouseId,
            'inventory' => [
                'record_count' => (int)($inventorySummary?->record_count ?? 0),
                'sku_count' => (int)($inventorySummary?->sku_count ?? 0),
                'qty_total' => (float)($inventorySummary?->qty_total ?? 0),
            ],
            'putaway' => [
                'item_count' => (int)($putawaySummary?->item_count ?? 0),
                'unique_items' => (int)($putawaySummary?->unique_items ?? 0),
                'total_quantity' => (float)($putawaySummary?->total_quantity ?? 0),
            ],
            'kpi_latest' => $latestKpi ? [
                'kpi_date' => (string)$latestKpi->kpi_date,
                'kpi_period' => (string)$latestKpi->kpi_period,
                'total_inventory_value' => (float)($latestKpi->total_inventory_value ?? 0),
                'total_items_count' => (int)($latestKpi->total_items_count ?? 0),
                'inventory_accuracy_percentage' => (float)($latestKpi->inventory_accuracy_percentage ?? 0),
                'order_fulfillment_rate' => (float)($latestKpi->order_fulfillment_rate ?? 0),
            ] : null,
        ];
    }
}
