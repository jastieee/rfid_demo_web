<?php

namespace App\Http\Controllers;

use App\Models\RetailItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class RetailItemController extends Controller
{
    /** GET /api/retail/items */
    public function index()
    {
        return response()->json(
            RetailItem::orderBy('created_at', 'desc')->get()
        );
    }

    /** POST /api/retail/items */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'item_name'   => 'required|string|max:150',
            'sku'         => 'required|string|max:100|unique:retail_items,sku',
            'category'    => 'nullable|string|max:100',
            'brand'       => 'nullable|string|max:100',
            'price'       => 'nullable|numeric|min:0',
            'cost_price'  => 'nullable|numeric|min:0',
            'unit'        => 'nullable|string|max:30',
            'supplier'    => 'nullable|string|max:150',
            'description' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $item = RetailItem::create($request->only([
            'item_name', 'sku', 'category', 'brand',
            'price', 'cost_price', 'unit', 'supplier', 'description',
        ]));

        return response()->json(['status' => 'created', 'data' => $item], 201);
    }

    /** GET /api/retail/items/{id} */
    public function show($id)
    {
        return response()->json(RetailItem::findOrFail($id));
    }

    /** PUT /api/retail/items/{id} */
    public function update(Request $request, $id)
    {
        $item = RetailItem::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'item_name'   => 'sometimes|string|max:150',
            'sku'         => 'sometimes|string|max:100|unique:retail_items,sku,' . $id,
            'category'    => 'nullable|string|max:100',
            'brand'       => 'nullable|string|max:100',
            'price'       => 'nullable|numeric|min:0',
            'cost_price'  => 'nullable|numeric|min:0',
            'unit'        => 'nullable|string|max:30',
            'supplier'    => 'nullable|string|max:150',
            'description' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $item->update($request->only([
            'item_name', 'sku', 'category', 'brand',
            'price', 'cost_price', 'unit', 'supplier', 'description',
        ]));

        return response()->json(['status' => 'updated', 'data' => $item]);
    }

    /** DELETE /api/retail/items/{id} */
    public function destroy($id)
    {
        RetailItem::findOrFail($id)->delete();
        return response()->json(['status' => 'deleted']);
    }

    /** GET /api/retail/items/categories */
    public function categories()
    {
        return response()->json(RetailItem::getCategories());
    }

    /** GET /api/retail/items/brands */
    public function brands()
    {
        return response()->json(RetailItem::getBrands());
    }

    /** GET /api/retail/items/epc/{epc} */
    public function findByEpc($epc)
    {
        $item = RetailItem::findByEpc($epc);

        if (!$item) {
            return response()->json([
                'status'  => 'not_found',
                'message' => 'EPC not registered',
            ], 404);
        }

        return response()->json(['status' => 'found', 'data' => $item]);
        // FIX 1: Removed the duplicate orphaned return + stray closing brace that
        // appeared here in the original, causing a PHP parse error.
    }

    /**
     * POST /api/retail/items/import
     * Accepts .xlsx or .csv file and bulk-inserts rows.
     * Skips rows with duplicate SKU (keeps existing).
     */
    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv,txt|max:10240',
        ]);

        $file      = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension());
        $rows      = [];

        // ── Parse file ───────────────────────────────────────────
        if ($extension === 'csv' || $extension === 'txt') {
            $rows = $this->parseCsv($file->getRealPath());
        } else {
            $rows = $this->parseXlsx($file->getRealPath());
        }

        if (empty($rows)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'No valid rows found in file.',
            ], 422);
        }

        // ── Required columns ─────────────────────────────────────
        $required = ['sku', 'item_name'];
        $headers  = array_keys($rows[0]);
        foreach ($required as $col) {
            if (!in_array($col, $headers)) {
                return response()->json([
                    'status'  => 'error',
                    'message' => "Missing required column: {$col}",
                ], 422);
            }
        }

        // ── Insert / skip ─────────────────────────────────────────
        $inserted = 0;
        $skipped  = 0;
        $errors   = [];

        DB::beginTransaction();
        try {
            foreach ($rows as $i => $row) {
                $sku  = trim($row['sku']       ?? '');
                $name = trim($row['item_name'] ?? '');

                if (!$sku || !$name) {
                    // FIX 2: Record why the row was skipped instead of silently dropping it.
                    $errors[] = "Row " . ($i + 1) . ": missing required sku or item_name, skipped.";
                    $skipped++;
                    continue;
                }

                // Skip duplicate SKU
                if (RetailItem::where('sku', $sku)->exists()) {
                    $errors[] = "Row " . ($i + 1) . ": SKU '{$sku}' already exists, skipped.";
                    $skipped++;
                    continue;
                }

                RetailItem::create([
                    'sku'         => $sku,
                    'item_name'   => $name,
                    'category'    => trim($row['category']    ?? '') ?: null,
                    'brand'       => trim($row['brand']       ?? '') ?: null,
                    'price'       => is_numeric($row['price']      ?? null) ? $row['price']      : null,
                    'cost_price'  => is_numeric($row['cost_price'] ?? null) ? $row['cost_price'] : null,
                    'unit'        => trim($row['unit']        ?? '') ?: 'pcs',
                    'supplier'    => trim($row['supplier']    ?? '') ?: null,
                    'description' => trim($row['description'] ?? '') ?: null,
                ]);

                $inserted++;
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Import failed: ' . $e->getMessage(),
            ], 500);
        }

        return response()->json([
            'status'   => 'ok',
            'inserted' => $inserted,
            'skipped'  => $skipped,
            'warnings' => $errors,
        ]);
    }

    // ── Helpers ──────────────────────────────────────────────────

    private function parseCsv(string $path): array
    {
        $rows    = [];
        $headers = null;

        if (($handle = fopen($path, 'r')) === false) return [];

        while (($line = fgetcsv($handle)) !== false) {
            // Detect and strip BOM
            if ($headers === null) {
                $line[0] = ltrim($line[0], "\xEF\xBB\xBF");
                $headers = array_map(fn($h) => strtolower(trim($h)), $line);
                continue;
            }
            if (count($line) !== count($headers)) continue;
            $rows[] = array_combine($headers, $line);
        }

        fclose($handle);
        return $rows;
    }

    private function parseXlsx(string $path): array
    {
        // Use PhpSpreadsheet if available, otherwise fall back to zip+xml
        if (class_exists(\PhpOffice\PhpSpreadsheet\IOFactory::class)) {
            return $this->parseWithPhpSpreadsheet($path);
        }
        return $this->parseXlsxFallback($path);
    }

    private function parseWithPhpSpreadsheet(string $path): array
    {
        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
        $sheet       = $spreadsheet->getActiveSheet();
        $data        = $sheet->toArray(null, true, true, false);

        if (empty($data)) return [];

        $headers = array_map(fn($h) => strtolower(trim((string)$h)), array_shift($data));
        $rows    = [];

        foreach ($data as $line) {
            if (array_filter($line, fn($v) => $v !== null && $v !== '')) {
                $rows[] = array_combine($headers, array_map(fn($v) => (string)($v ?? ''), $line));
            }
        }

        return $rows;
    }

    private function parseXlsxFallback(string $path): array
    {
        // Minimal xlsx reader using zip + shared strings
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) return [];

        $sharedStrings = [];
        $ssXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($ssXml) {
            $ss = simplexml_load_string($ssXml);
            foreach ($ss->si as $si) {
                $sharedStrings[] = (string)$si->t ?? implode('', array_map(fn($r) => (string)$r->t, iterator_to_array($si->r ?? [])));
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if (!$sheetXml) return [];

        $sheet = simplexml_load_string($sheetXml);
        $data  = [];

        foreach ($sheet->sheetData->row as $row) {
            $rowData = [];
            foreach ($row->c as $cell) {
                $type  = (string)($cell['t'] ?? '');
                $value = (string)($cell->v ?? '');
                if ($type === 's') $value = $sharedStrings[(int)$value] ?? '';
                $rowData[] = $value;
            }
            $data[] = $rowData;
        }

        if (empty($data)) return [];

        $headers = array_map(fn($h) => strtolower(trim($h)), array_shift($data));
        $rows    = [];

        foreach ($data as $line) {
            while (count($line) < count($headers)) $line[] = '';
            $rows[] = array_combine($headers, $line);
        }

        return $rows;
    }
}