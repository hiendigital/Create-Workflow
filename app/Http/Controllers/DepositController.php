<?php

namespace App\Http\Controllers;

use App\Models\PaymentTransaction;
use App\Services\SepayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DepositController extends Controller
{
    public function __construct(private readonly SepayService $sepay)
    {
    }

    public function index(): View
    {
        return view('deposit');
    }

    /**
     * Create a pending transaction and return the VietQR payment details (AJAX).
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:10000', 'max:50000000'],
        ]);

        $code = $this->sepay->generateTransactionCode();

        $transaction = $request->user()->transactions()->create([
            'transaction_code' => $code,
            'amount' => $data['amount'],
            'status' => 'pending',
            'payment_gateway' => 'sepay',
        ]);

        return response()->json([
            'transaction_id' => $transaction->id,
            'transaction_code' => $transaction->transaction_code,
            'amount' => (float) $transaction->amount,
            'qr_url' => $this->sepay->vietQrUrl($transaction->transaction_code, (float) $transaction->amount),
            'bank_code' => config('services.sepay.bank_code'),
            'bank_account' => config('services.sepay.bank_account'),
            'account_name' => config('services.sepay.account_name'),
            'status_url' => route('deposit.status', $transaction),
        ]);
    }

    /**
     * Polled by the deposit page to detect when SEPAY confirms payment (AJAX).
     */
    public function status(Request $request, PaymentTransaction $transaction): JsonResponse
    {
        abort_unless($transaction->user_id === $request->user()->id, 403);

        return response()->json([
            'status' => $transaction->status,
            'balance' => (float) $request->user()->fresh()->balance,
        ]);
    }
}
