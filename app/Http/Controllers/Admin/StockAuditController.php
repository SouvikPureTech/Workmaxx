<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\StreamedResponse;
use File; 
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use App\Models\StockAudit;
use App\Models\StockBarcodeUpload;
use App\Models\StockAuditFinal;
use App\Models\Product;
use Illuminate\Support\Facades\Validator;
use App\Exports\StockAuditFinalExport;

class StockAuditController extends Controller
{
    public function __construct(Request $request)
    {
        # code...
    }

    public function index(Request $request)
    {
        # code...
        $paginate = 20;
        $data = StockAudit::orderBy('id','desc')->groupBy(DB::raw("DATE_FORMAT(created_at,'%Y-%m-%d')"))->paginate($paginate);
       
        return view('admin.stockaudit.list', compact('data'));
    }

    //  public function upload_csv(Request $request)
    // {
    //     $request->validate([
    //         'csv' => 'required'
    //     ]);
        
    //     $params = $request->except('_token');
    //     $entryDate = $params['entry_date'];
        
    //     // Delete existing records for this date
    //     StockBarcodeUpload::where('entry_date', $entryDate)->delete();
        
    //     // Process the CSV in a more efficient way
    //     $rows = Excel::toArray([], $request->file('csv'));
    //     $data = $rows[0];
        
    //     // Remove header if exists
    //     if (is_string($data[0][0]) && !is_numeric($data[0][0])) {
    //         array_shift($data);
    //     }
        
    //     // Process in chunks to avoid memory issues
    //     $chunks = array_chunk($data, 2000); // Process 500 rows at a time
    //     $validBarcodes = [];
    //     $invalidBarcodes = [];
     
    //     foreach ($chunks as $chunk) {
    //         $batchData = [];
            
    //         foreach ($chunk as $item) {
    //             $org_barcode_no = $item[0];
    //             $barcode_no = trim($org_barcode_no);
                
    //             $getBarcodeDetailsStock = getBarcodeDetailsStock($barcode_no);
                
    //             if (empty($getBarcodeDetailsStock)) {
    //                 $invalidBarcodes[] = $org_barcode_no;
    //                 continue;
    //             }
                
    //             $product_id = $getBarcodeDetailsStock['product_id'];
                
    //             $batchData[] = [
    //                 'product_id' => $product_id,
    //                 'barcode_no' => $barcode_no,
    //                 'entry_date' => $entryDate,
    //                 'created_at' => now(),
    //                 'updated_at' => now()
    //             ];
                
    //             $validBarcodes[] = $barcode_no;
    //         }
            
    //         // Bulk insert for this chunk
    //         if (!empty($batchData)) {
    //             StockBarcodeUpload::insert($batchData);
    //         }
    //         // Reset the batch data for next chunk
    //         $batchData = [];
            
    //     }
        
    //     // If there are invalid barcodes, show error but continue with valid ones
    //     if (!empty($invalidBarcodes)) {
    //         $errorMsg = "Mismatched or Unknown Barcodes: " . implode(', ', array_slice($invalidBarcodes, 0, 10));
    //         if (count($invalidBarcodes) > 10) {
    //             $errorMsg .= " and " . (count($invalidBarcodes) - 10) . " more";
    //         }
    //         Session::flash('messageErr', $errorMsg);
    //     }
        
    //     $this->setQuantity($entryDate);
        
    //     $successMsg = "Godown Stock Uploaded Successfully for " . date('d/m/Y', strtotime($entryDate));
    //     Session::flash('message', $successMsg);
        
    //     return redirect()->route('admin.stockaudit.list');
    // }
    
    public function upload_csv(Request $request)
    {
        $request->validate([
            'csv' => 'required', 
        ]);
    
        $entryDate = $request->entry_date;
    
        // Store the file temporarily
        $path = $request->file('csv')->store('temp-stock-uploads');
    
        // Dispatch the job to the queue
        \App\Jobs\ProcessGodownStockUpload::dispatch(
            $path,
            $entryDate,
            auth()->id()
        );
    
        Session::flash(
            'message',
            'Godown Stock upload started in the background for ' . date('d/m/Y', strtotime($entryDate)) . '. 
             You can close this window – processing will continue automatically.'
        );
    
        return redirect()->route('admin.stockaudit.list');
    }


   

    public function get_uploaded_log_csv(Request $request)
    {
        # Get Uploaded Log CSV...
        $entry_date = $request->entry_date;

        $data = StockBarcodeUpload::select('product_id')->selectRaw("COUNT(barcode_no) AS quantity")->with('product:id,name')->where('entry_date',$entry_date)->groupBy('product_id')->get()->toArray();

        $myArr = array();
        if(!empty($data)){
            foreach($data as $item){
                $myArr[] = array(
                    'product_name' => $item['product']['name'],
                    'quantity' => $item['quantity']
                );
            }
        }
        
        // dd($myArr);


        $fileName = "Workmax-Godown-Stock-".date('Y-m-d',strtotime($entry_date)).".csv";
        $headers = array(
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$fileName",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        );

        $columns = array('Product','Quantity');


        $callback = function() use($myArr, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);            

            if(!empty($myArr)){
                foreach ($myArr as $item) {          
                    $row['Product']  = $item['product_name'];
                    $row['Quantity'] = $item['quantity'];
                                    
                    fputcsv($file, array($row['Product'], $row['Quantity'] ));                
                }
            } 
            
            fclose($file);
        };
        return response()->stream($callback, 200, $headers);

    }

    public function view_final_stock(Request $request,$entry_date)
    {
        # View Final Stock...
        $paginate = 20;
        $search = !empty($request->search)?$request->search:'';
        $stock_status = !empty($request->stock_status)?$request->stock_status:'';
        $data = StockAuditFinal::where('entry_date',$entry_date);
        $countData = StockAuditFinal::where('entry_date',$entry_date);
        
        if(!empty($search)){
            $data = $data->whereHas('product', function($q) use ($search){
                $q->where('name', 'LIKE', '%'.$search.'%');
            });
            $countData = $countData->whereHas('product', function($q) use ($search){
                $q->where('name', 'LIKE', '%'.$search.'%');
            });
        }

        if(!empty($stock_status)){
            $data = $data->where('stock_status',$stock_status);
            $countData = $countData->where('stock_status',$stock_status);
        }
        // dd($data->get()->toArray());
        $data = $data->paginate($paginate);
        $countData = $countData->count();

        $data->appends([
            'search' => $search,
            'stock_status' => $stock_status,
            'page' => $request->page
        ]);

        return view('admin.stockaudit.view-stock', compact('data','countData','entry_date','search','stock_status','paginate'));
    }
    
     public function exportFinalStock(Request $request, $entry_date)
    {
        $entryDate = date('Y-m-d', strtotime($entry_date));
    
        $search = $request->input('search', '');
        $stockStatus = $request->input('stock_status', '');
    
        $fileName = 'Stock-Audit-Final-' . $entryDate . '.xlsx';
    
        return Excel::download(
            new StockAuditFinalExport(
                $entryDate,
                $search,
                $stockStatus
            ),
            $fileName
        );
    }
}
