<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function dashboard(): JsonResponse
    {
        $todaySales = Transaction::where('status', 'completed')
            ->whereDate('transaction_at', today())
            ->sum('total_amount');

        $todayTransactions = Transaction::where('status', 'completed')
            ->whereDate('transaction_at', today())
            ->count();

        $totalUtang = Customer::where('is_active', true)->sum('total_balance');

        $lowStockCount = Product::where('is_active', true)
            ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')
            ->count();

        return response()->json([
            'data' => [
                'today_sales' => (float) $todaySales,
                'today_transactions' => $todayTransactions,
                'total_utang' => (float) $totalUtang,
                'low_stock_count' => $lowStockCount,
            ],
        ]);
    }

    public function sales(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'period' => ['nullable', 'in:daily,weekly,monthly'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $period = $validated['period'] ?? 'daily';
        $query = Transaction::where('status', 'completed');

        if (! empty($validated['from'])) {
            $query->whereDate('transaction_at', '>=', $validated['from']);
        }

        if (! empty($validated['to'])) {
            $query->whereDate('transaction_at', '<=', $validated['to']);
        }

        $dateFormat = match ($period) {
            'weekly' => '%x-W%v',
            'monthly' => '%Y-%m',
            default => '%Y-%m-%d',
        };

        $sales = $query
            ->selectRaw("DATE_FORMAT(transaction_at, '{$dateFormat}') as period")
            ->selectRaw('COUNT(*) as transaction_count')
            ->selectRaw('SUM(total_amount) as total_sales')
            ->groupBy('period')
            ->orderBy('period')
            ->get()
            ->map(fn ($row) => [
                'period' => $row->period,
                'transaction_count' => (int) $row->transaction_count,
                'total_sales' => (float) $row->total_sales,
            ]);

        return response()->json([
            'data' => $sales,
        ]);
    }

    public function bestSellingProducts(Request $request): JsonResponse
    {
        $limit = $request->integer('limit', 10);

        $products = TransactionItem::query()
            ->join('transactions', 'transaction_items.transaction_id', '=', 'transactions.id')
            ->join('products', 'transaction_items.product_id', '=', 'products.id')
            ->where('transactions.status', 'completed')
            ->when($request->filled('from'), function ($query) use ($request) {
                $query->whereDate('transactions.transaction_at', '>=', $request->date('from'));
            })
            ->when($request->filled('to'), function ($query) use ($request) {
                $query->whereDate('transactions.transaction_at', '<=', $request->date('to'));
            })
            ->select([
                'products.id',
                'products.product_name',
                'products.barcode',
                DB::raw('SUM(transaction_items.quantity) as total_quantity_sold'),
                DB::raw('SUM(transaction_items.subtotal) as total_sales'),
            ])
            ->groupBy('products.id', 'products.product_name', 'products.barcode')
            ->orderByDesc('total_quantity_sold')
            ->limit($limit)
            ->get()
            ->map(fn ($product) => [
                'id' => $product->id,
                'product_name' => $product->product_name,
                'barcode' => $product->barcode,
                'total_quantity_sold' => (int) $product->total_quantity_sold,
                'total_sales' => (float) $product->total_sales,
            ]);

        return response()->json([
            'data' => $products,
        ]);
    }
}
