<?php

namespace App\Http\Controllers;

use App\Models\ExcelLog;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ExcelLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $logs = ExcelLog::with('transaction')
            ->latest('export_date')
            ->paginate($request->integer('per_page', 15));

        return response()->json($logs);
    }

    public function show(ExcelLog $excelLog): JsonResponse
    {
        return response()->json([
            'data' => $excelLog->load('transaction'),
        ]);
    }

    public function exportTransactions(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $transactions = Transaction::with(['user', 'customer', 'items.product'])
            ->where('status', 'completed')
            ->when(! empty($validated['from']), function ($query) use ($validated) {
                $query->whereDate('transaction_at', '>=', $validated['from']);
            })
            ->when(! empty($validated['to']), function ($query) use ($validated) {
                $query->whereDate('transaction_at', '<=', $validated['to']);
            })
            ->oldest('transaction_at')
            ->get();

        Storage::disk('local')->makeDirectory('exports');

        $fileName = 'transactions-'.now()->format('Ymd-His').'.csv';
        $relativePath = 'exports/'.$fileName;
        $fullPath = Storage::disk('local')->path($relativePath);
        $handle = fopen($fullPath, 'w');

        fputcsv($handle, [
            'Transaction Number',
            'Date',
            'Cashier',
            'Customer',
            'Payment Method',
            'Product',
            'Quantity',
            'Price',
            'Subtotal',
            'Transaction Total',
            'Amount Received',
            'Change',
        ]);

        foreach ($transactions as $transaction) {
            foreach ($transaction->items as $item) {
                fputcsv($handle, [
                    $transaction->transaction_number,
                    $transaction->transaction_at?->format('Y-m-d H:i:s'),
                    $transaction->user?->name,
                    $transaction->customer?->customer_name,
                    $transaction->payment_method,
                    $item->product?->product_name,
                    $item->quantity,
                    $item->price,
                    $item->subtotal,
                    $transaction->total_amount,
                    $transaction->amount_received,
                    $transaction->change_amount,
                ]);
            }
        }

        fclose($handle);

        $log = ExcelLog::create([
            'transaction_id' => null,
            'export_date' => now(),
            'file_path' => $relativePath,
            'status' => 'generated',
            'notes' => "Exported {$transactions->count()} transactions.",
        ]);

        return response()->json([
            'message' => 'Transaction export generated successfully.',
            'data' => [
                'log' => $log,
                'file_path' => $relativePath,
                'full_path' => $fullPath,
                'transaction_count' => $transactions->count(),
            ],
        ], 201);
    }
}
