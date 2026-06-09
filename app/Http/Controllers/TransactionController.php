<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransactionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $transactions = Transaction::with(['user', 'customer', 'items.product'])
            ->when($request->filled('payment_method'), function ($query) use ($request) {
                $query->where('payment_method', $request->string('payment_method'));
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->string('status'));
            })
            ->when($request->filled('from'), function ($query) use ($request) {
                $query->whereDate('transaction_at', '>=', $request->date('from'));
            })
            ->when($request->filled('to'), function ($query) use ($request) {
                $query->whereDate('transaction_at', '<=', $request->date('to'));
            })
            ->latest('transaction_at')
            ->paginate($request->integer('per_page', 15));

        return response()->json($transactions);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => ['nullable', 'exists:users,id'],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'payment_method' => ['required', 'in:cash,gcash,online,utang'],
            'amount_received' => ['nullable', 'numeric', 'min:0'],
            'transaction_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        $user = $this->userFromBearerToken($request);

        if (! $user && empty($validated['user_id'])) {
            throw ValidationException::withMessages([
                'user_id' => 'A logged-in user token or user_id is required.',
            ]);
        }

        if ($validated['payment_method'] === 'utang' && empty($validated['customer_id'])) {
            throw ValidationException::withMessages([
                'customer_id' => 'Customer is required for utang transactions.',
            ]);
        }

        $transaction = DB::transaction(function () use ($validated, $user) {
            $items = collect($validated['items']);
            $productIds = $items->pluck('product_id')->unique()->values();

            $products = Product::whereIn('id', $productIds)
                ->where('is_active', true)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $transactionItems = [];
            $totalAmount = 0;

            foreach ($items as $item) {
                $product = $products->get($item['product_id']);

                if (! $product) {
                    throw ValidationException::withMessages([
                        'items' => 'One or more products are inactive or unavailable.',
                    ]);
                }

                if ($product->stock_quantity < $item['quantity']) {
                    throw ValidationException::withMessages([
                        'items' => "Not enough stock for {$product->product_name}.",
                    ]);
                }

                $price = (float) $product->price;
                $subtotal = $price * $item['quantity'];
                $totalAmount += $subtotal;

                $transactionItems[] = [
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'price' => $price,
                    'subtotal' => $subtotal,
                ];
            }

            $amountReceived = isset($validated['amount_received'])
                ? (float) $validated['amount_received']
                : null;

            if ($validated['payment_method'] === 'cash' && $amountReceived < $totalAmount) {
                throw ValidationException::withMessages([
                    'amount_received' => 'Amount received must be equal to or greater than the total amount.',
                ]);
            }

            $changeAmount = $validated['payment_method'] === 'cash'
                ? max($amountReceived - $totalAmount, 0)
                : 0;

            $transaction = Transaction::create([
                'user_id' => $user?->id ?? $validated['user_id'],
                'customer_id' => $validated['customer_id'] ?? null,
                'transaction_number' => $this->makeTransactionNumber(),
                'total_amount' => $totalAmount,
                'payment_method' => $validated['payment_method'],
                'amount_received' => $amountReceived,
                'change_amount' => $changeAmount,
                'status' => 'completed',
                'transaction_at' => $validated['transaction_at'] ?? now(),
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($transactionItems as $transactionItem) {
                $transaction->items()->create($transactionItem);

                Product::whereKey($transactionItem['product_id'])->decrement(
                    'stock_quantity',
                    $transactionItem['quantity']
                );
            }

            if ($validated['payment_method'] === 'utang') {
                Customer::whereKey($validated['customer_id'])->increment('total_balance', $totalAmount);
            }

            return $transaction->load(['user', 'customer', 'items.product']);
        });

        return response()->json([
            'message' => 'Transaction completed successfully.',
            'data' => $transaction,
        ], 201);
    }

    public function show(Transaction $transaction): JsonResponse
    {
        return response()->json([
            'data' => $transaction->load(['user', 'customer', 'items.product', 'creditPayments']),
        ]);
    }

    public function cancel(Transaction $transaction): JsonResponse
    {
        if ($transaction->status === 'cancelled') {
            return response()->json([
                'message' => 'Transaction is already cancelled.',
                'data' => $transaction->load(['items.product']),
            ]);
        }

        DB::transaction(function () use ($transaction) {
            $transaction->load('items');

            foreach ($transaction->items as $item) {
                Product::whereKey($item->product_id)->increment('stock_quantity', $item->quantity);
            }

            if ($transaction->payment_method === 'utang' && $transaction->customer_id) {
                Customer::whereKey($transaction->customer_id)->decrement('total_balance', $transaction->total_amount);
            }

            $transaction->update([
                'status' => 'cancelled',
            ]);
        });

        return response()->json([
            'message' => 'Transaction cancelled successfully.',
            'data' => $transaction->fresh()->load(['user', 'customer', 'items.product']),
        ]);
    }

    private function makeTransactionNumber(): string
    {
        do {
            $number = 'TRX-'.now()->format('YmdHis').'-'.random_int(1000, 9999);
        } while (Transaction::where('transaction_number', $number)->exists());

        return $number;
    }

    private function userFromBearerToken(Request $request): ?User
    {
        $token = $request->bearerToken();

        if (! $token) {
            return null;
        }

        return User::where('api_token_hash', hash('sha256', $token))
            ->where('is_active', true)
            ->first();
    }
}
