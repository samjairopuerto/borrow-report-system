<?php

namespace App\Services;

use App\Models\BorrowItem;
use App\Models\Item;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** CSV exports. */
class ReportService
{
    public const TYPES = ['loans' => 'All loans', 'overdue' => 'Overdue items', 'inventory' => 'Inventory'];

    public function download(string $type): StreamedResponse
    {
        [$header, $query, $row] = match ($type) {
            'inventory' => [
                ['Asset tag', 'Serial', 'Name', 'Brand/model', 'Category', 'Tracking', 'Total units', 'Status', 'Location'],
                Item::query()->with('category'),
                fn (Item $i) => [$i->asset_tag, $i->serial_number, $i->name, $i->brand_model, $i->category->name, $i->tracking->label(), $i->quantity_total, $i->status->label(), $i->location],
            ],
            default => [
                ['Request', 'Borrower', 'Department', 'Asset tag', 'Item', 'Qty', 'Pickup', 'Due', 'Checked out', 'Returned', 'Overdue/late', 'Damaged', 'Missing accessories'],
                ($type === 'overdue' ? BorrowItem::query()->overdue() : BorrowItem::query()->whereNotNull('checked_out_at'))->with(['item', 'request.borrower']),
                fn (BorrowItem $l) => [
                    $l->borrow_request_id, $l->request->borrower->name, $l->request->borrower->department, $l->item->asset_tag, $l->item->name, $l->quantity,
                    $l->request->pickup_date->toDateString(), $l->request->due_date->toDateString(), $l->checked_out_at, $l->returned_at,
                    ($l->is_overdue || $l->isOverdueNow()) ? 'yes' : 'no', $l->is_damaged ? 'yes' : 'no', $l->has_missing_accessories ? 'yes' : 'no',
                ],
            ],
        };

        return response()->streamDownload(function () use ($header, $query, $row) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $header, escape: '');

            foreach ($query->lazyById(500) as $model) {
                fputcsv($out, array_map($this->safe(...), $row($model)), escape: '');
            }
            fclose($out);
        }, "{$type}-".today()->toDateString().'.csv', ['Content-Type' => 'text/csv']);
    }

    /** Stop spreadsheet apps from running user text as a formula. */
    private function safe(mixed $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
