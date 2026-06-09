<?php

namespace App\Http\Controllers;

use App\Models\CreditPayment;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CreditPaymentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $payments = CreditPayment::with(['customer', 'transaction'])
            ->when($request->filled('customer_id'), function ($query) use ($request) {
                $query->where('customer_id', $request->integer('customer_id'));
            })
            ->latest('payment_date')
            ->paginate($request->integer('per_page', 15));

        return response()->json($payments);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'transaction_id' => ['nullable', 'exists:transactions,id'],
            'amount_paid' => ['required', 'numeric', 'min:0.01'],
            'payment_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        $payment = DB::transaction(function () use ($validated) {
            $customer = Customer::lockForUpdate()->findOrFail($validated['customer_id']);
            $amountPaid = (float) $validated['amount_paid'];
            $currentBalance = (float) $customer->total_balance;
            $remainingBalance = max($currentBalance - $amountPaid, 0);

            $customer->update([
                'total_balance' => $remainingBalance,
            ]);

            return CreditPayment::create([
                'customer_id' => $customer->id,
                'transaction_id' => $validated['transaction_id'] ?? null,
                'amount_paid' => $amountPaid,
                'payment_date' => $validated['payment_date'] ?? now()->toDateString(),
                'remaining_balance' => $remainingBalance,
                'notes' => $validated['notes'] ?? null,
            ]);
        });

        return response()->json([
            'message' => 'Credit payment recorded successfully.',
            'data' => $payment->load(['customer', 'transaction']),
        ], 201);
    }

    public function show(CreditPayment $creditPayment): JsonResponse
    {
        return response()->json([
            'data' => $creditPayment->load(['customer', 'transaction']),
        ]);
    }
}
