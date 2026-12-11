<?php

namespace App\Exports;

use App\Models\StockAuditFinal;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class StockAuditFinalExport implements
    FromQuery,
    WithHeadings,
    WithMapping,
    ShouldAutoSize,
    WithStyles
{
    protected $entryDate;
    protected $search;
    protected $stockStatus;

    protected $rowNumber = 0;

    public function __construct(
        $entryDate,
        $search = '',
        $stockStatus = ''
    ) {
        $this->entryDate = $entryDate;
        $this->search = $search;
        $this->stockStatus = $stockStatus;
    }

    /**
     * Fetch all matching records, not just the current page.
     */
    public function query()
    {
        $query = StockAuditFinal::query()
            ->with('product:id,name')
            ->where('entry_date', $this->entryDate);

        if ($this->search !== '') {
            $query->whereHas('product', function ($q) {
                $q->where(
                    'name',
                    'LIKE',
                    '%' . $this->search . '%'
                );
            });
        }

        if ($this->stockStatus !== '') {
            $query->where(
                'stock_status',
                $this->stockStatus
            );
        }

        return $query->orderBy('id');
    }

    /**
     * Excel column headings.
     */
    public function headings(): array
    {
        return [
            '#',
            'Product',
            'System Quantity (Ctns)',
            'Godown Quantity (Ctns)',
            'Stock Status',
            'Entry Date',
        ];
    }

    /**
     * Map each database record to an Excel row.
     */
   
    
    public function map($item): array
    {
        $this->rowNumber++;
    
        $statuses = [
            'matched'       => 'Matched',
            'excess_system' => 'Excess In System',
            'excess_godown' => 'Excess In Godown',
        ];
    
        $systemQuantity = $item->system_quantity;
        $godownQuantity = $item->godown_quantity;
    
        // Convert null, empty strings, and missing quantities to numeric zero.
        $systemQuantity = ($systemQuantity === null || $systemQuantity === '')
            ? 0
            : (float) $systemQuantity;
    
        $godownQuantity = ($godownQuantity === null || $godownQuantity === '')
            ? 0
            : (float) $godownQuantity;
    
        return [
            $this->rowNumber,
            optional($item->product)->name ?? 'Unknown Product',
            $systemQuantity,
            $godownQuantity,
            $statuses[$item->stock_status] ?? $item->stock_status,
            $item->entry_date,
        ];
    }



    /**
     * Style the Excel heading row.
     */
    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => [
                    'bold' => true,
                ],
            ],
        ];
    }
}
