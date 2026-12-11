<?php

namespace App\Jobs;

use App\Models\StockBarcodeUpload;
use App\Models\StockAudit;
use App\Models\StockAuditFinal;
use App\Models\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\DB;
use Exception;

class ProcessGodownStockUpload implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 600;          // 10 minutes 
    public $tries   = 2;

    protected $filePath;
    protected $entryDate;
    protected $userId;

    public function __construct(string $filePath, string $entryDate, $userId = null)
    {
        $this->filePath  = $filePath;
        $this->entryDate = $entryDate;
        $this->userId    = $userId;
    }

   
    
//  public function handle()
// {
//     set_time_limit(0);
//     ini_set('memory_limit', '1024M');

//     $disk = config('filesystems.default');

//     try {
//         if (!Storage::disk($disk)->exists($this->filePath)) {
//             throw new Exception("Upload file not found: {$this->filePath}");
//         }

//         $rows = Excel::toArray([], $this->filePath, $disk);
//         $data = $rows[0] ?? [];

//         // Remove header row if present
//         if (!empty($data) && is_string($data[0][0] ?? null) && !is_numeric($data[0][0])
//             && stripos($data[0][0], 're') !== 0) {
//             array_shift($data);
//         }

//         // Unique, trimmed barcodes
//         $barcodes = [];
//         foreach ($data as $row) {
//             $b = trim((string) ($row[0] ?? ''));
//             if ($b !== '') $barcodes[$b] = true;
//         }
//         $barcodes = array_keys($barcodes);

//         Log::info("Godown upload: " . count($barcodes) . " unique barcodes for {$this->entryDate}");

//         StockBarcodeUpload::where('entry_date', $this->entryDate)->delete();

//         $invalidBarcodes = [];
//         $start = microtime(true);

//         foreach (array_chunk($barcodes, 1000) as $i => $chunk) {
//             // One query per chunk, only the columns we need
//             $found = DB::table('stock_boxes')
//                 ->select('barcode_no', 'product_id')
//                 ->whereIn('barcode_no', $chunk)
//                 ->get();

//             // Case-insensitive map (DB is case-insensitive, PHP arrays are not)
//             $map = [];
//             foreach ($found as $r) {
//                 $key = strtolower(trim($r->barcode_no));
//                 if (!isset($map[$key])) $map[$key] = $r;
//             }

//             $batchData = [];
//             $now = now();

//             foreach ($chunk as $barcode_no) {
//                 $hit = $map[strtolower($barcode_no)] ?? null;

//                 if (!$hit) {
//                     $invalidBarcodes[] = $barcode_no;
//                     continue;
//                 }

//                 $batchData[] = [
//                     'product_id' => $hit->product_id,
//                     'barcode_no' => $hit->barcode_no,
//                     'entry_date' => $this->entryDate,
//                     'created_at' => $now,
//                     'updated_at' => $now,
//                 ];
//             }

//             if ($batchData) StockBarcodeUpload::insert($batchData);

//             Log::info("Chunk " . ($i + 1) . " done, " . round(microtime(true) - $start, 1) . "s elapsed");
//         }

//         if (!empty($invalidBarcodes)) {
//             $msg = count($invalidBarcodes) . " unknown barcodes for {$this->entryDate}: "
//                  . implode(', ', array_slice($invalidBarcodes, 0, 20));
//             Log::warning($msg);
//         }

//         $this->setQuantity($this->entryDate);

//         Storage::disk($disk)->delete($this->filePath);
//         Log::info("Godown stock upload completed for {$this->entryDate}");

//     } catch (Exception $e) {
//         Log::error("Godown stock upload failed for {$this->entryDate}: " . $e->getMessage());
//         throw $e;
//     }
// }

public function handle()
{
    set_time_limit(0);
    ini_set('memory_limit', '1024M');

    $disk = config('filesystems.default');
    $entryDate = date('Y-m-d', strtotime($this->entryDate));

    try {
        if (!Storage::disk($disk)->exists($this->filePath)) {
            throw new Exception("Upload file not found: {$this->filePath}");
        }

        // Read uploaded Excel/CSV file.
        $rows = Excel::toArray([], $this->filePath, $disk);
        $data = $rows[0] ?? [];

        if (empty($data)) {
            throw new Exception('The uploaded file is empty.');
        }

        // Remove a recognized barcode header, if present.
        $firstCell = strtolower(trim((string) ($data[0][0] ?? '')));

        if (
            str_contains($firstCell, 'barcode') ||
            in_array($firstCell, ['serial no', 'serial_no'], true)
        ) {
            array_shift($data);
        }

        // Collect unique barcodes, ignoring case and empty cells.
        $uniqueBarcodes = [];

        foreach ($data as $row) {
            $barcode = trim((string) ($row[0] ?? ''));

            if ($barcode === '') {
                continue;
            }

            $key = strtolower($barcode);
            $uniqueBarcodes[$key] = $barcode;
        }

        $barcodes = array_values($uniqueBarcodes);

        if (empty($barcodes)) {
            throw new Exception('No valid barcodes found in the uploaded file.');
        }

        Log::info('Godown upload started', [
            'entry_date' => $entryDate,
            'total_unique_barcodes' => count($barcodes),
        ]);

        // Match every barcode before deleting existing records.
        $validRows = [];
        $invalidBarcodes = [];

        foreach (array_chunk($barcodes, 1000) as $chunk) {
            $found = DB::table('stock_boxes')
                ->select('barcode_no', 'product_id')
                ->whereIn('barcode_no', $chunk)
                ->get();

            $barcodeMap = [];

            foreach ($found as $item) {
                $key = strtolower(trim((string) $item->barcode_no));

                if (!isset($barcodeMap[$key])) {
                    $barcodeMap[$key] = $item;
                }
            }

            foreach ($chunk as $barcode) {
                $key = strtolower($barcode);
                $matched = $barcodeMap[$key] ?? null;

                if (!$matched) {
                    $invalidBarcodes[] = $barcode;
                    continue;
                }

                $validRows[] = [
                    'product_id' => $matched->product_id,
                    'barcode_no' => $matched->barcode_no,
                    'entry_date' => $entryDate,
                ];
            }
        }

        $validCount = count($validRows);
        $invalidCount = count($invalidBarcodes);

        Log::info('Godown barcode validation completed', [
            'entry_date' => $entryDate,
            'matched_barcodes' => $validCount,
            'unmatched_barcodes' => $invalidCount,
            'unmatched_sample' => array_slice($invalidBarcodes, 0, 20),
        ]);

        // IMPORTANT: Do not delete old data if no barcode matches.
        if ($validCount === 0) {
            throw new Exception(
                'No uploaded barcodes matched stock_boxes. Existing stock data was preserved.'
            );
        }

        // Replace the upload and final audit atomically.
        DB::transaction(function () use ($validRows, $entryDate) {

            // Delete only records belonging to this entry date.
            StockBarcodeUpload::where('entry_date', $entryDate)->delete();

            StockAuditFinal::where('entry_date', $entryDate)->delete();

            // Insert valid barcode records in batches.
            foreach (array_chunk($validRows, 1000) as $chunk) {
                $now = now();

                foreach ($chunk as &$row) {
                    $row['created_at'] = $now;
                    $row['updated_at'] = $now;
                }

                unset($row);

                StockBarcodeUpload::insert($chunk);
            }

            // Generate the final stock audit from the inserted data.
            $this->setQuantity($entryDate);
        });

        // Delete the temporary upload only after the database transaction succeeds.
        Storage::disk($disk)->delete($this->filePath);

        Log::info('Godown stock upload completed successfully', [
            'entry_date' => $entryDate,
            'inserted_barcodes' => $validCount,
            'unmatched_barcodes' => $invalidCount,
        ]);

    } catch (\Throwable $e) {

        Log::error('Godown stock upload failed', [
            'entry_date' => $entryDate,
            'message' => $e->getMessage(),
        ]);

        throw $e;
    }
}

    
    
   private function setQuantity($entry_date)
{
    $entry_date = date('Y-m-d', strtotime($entry_date));

    // System quantity grouped by product.
    $systemStocks = StockAudit::where('entry_date', $entry_date)
        ->select('product_id')
        ->selectRaw('SUM(quantity) AS quantity')
        ->groupBy('product_id')
        ->pluck('quantity', 'product_id');

    // Godown quantity = number of uploaded barcode records per product.
    $godownStocks = StockBarcodeUpload::where('entry_date', $entry_date)
        ->select('product_id')
        ->selectRaw('COUNT(*) AS quantity')
        ->groupBy('product_id')
        ->pluck('quantity', 'product_id');

    // Include products from both sources.
    $productIds = $systemStocks->keys()
        ->merge($godownStocks->keys())
        ->unique()
        ->values();

    if ($productIds->isEmpty()) {
        throw new Exception(
            "No system or godown stock exists for {$entry_date}."
        );
    }

    $insertData = [];
    $now = now();

    foreach ($productIds as $productId) {
        $systemQuantity = (int) ($systemStocks[$productId] ?? 0);
        $godownQuantity = (int) ($godownStocks[$productId] ?? 0);

        if ($systemQuantity > $godownQuantity) {
            $status = 'excess_system';
        } elseif ($systemQuantity < $godownQuantity) {
            $status = 'excess_godown';
        } else {
            $status = 'matched';
        }

        $insertData[] = [
            'entry_date' => $entry_date,
            'product_id' => $productId,
            'system_quantity' => $systemQuantity,
            'godown_quantity' => $godownQuantity,
            'stock_status' => $status,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    foreach (array_chunk($insertData, 1000) as $chunk) {
        StockAuditFinal::insert($chunk);
    }

    Log::info('Final stock audit generated', [
        'entry_date' => $entry_date,
        'system_products' => $systemStocks->count(),
        'godown_products' => $godownStocks->count(),
        'final_records' => count($insertData),
    ]);
}

}