<?php

namespace App\Services;

use App\Models\PaymentTransaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SepayService
{
    /**
     * Build the VietQR image URL for a pending transaction. The bank app reads
     * the amount + the transaction_code (used as the transfer description), so
     * SEPAY can match the incoming transfer back to this transaction.
     */
    public function vietQrUrl(string $transactionCode, float $amount): string
    {
        $bank = config('services.sepay.bank_code');
        $account = config('services.sepay.bank_account');
        $name = config('services.sepay.account_name');

        return sprintf(
            'https://img.vietqr.io/image/%s-%s-compact2.png?%s',
            rawurlencode($bank),
            rawurlencode($account),
            http_build_query([
                'amount' => (int) round($amount),
                'addInfo' => $transactionCode,
                'accountName' => $name,
            ])
        );
    }

    /**
     * Create a unique, hard-to-guess deposit code, e.g. "NAP9F3K2Q8D".
     */
    public function generateTransactionCode(): string
    {
        do {
            $code = 'NAP' . Str::upper(Str::random(8));
        } while (PaymentTransaction::where('transaction_code', $code)->exists());

        return $code;
    }

    /**
     * Process an incoming SEPAY webhook payload. Idempotent: a transaction that
     * is already completed is left untouched. Returns true if a pending
     * transaction was completed by this call.
     *
     * @param  array<string, mixed>  $payload
     */
    public function handleWebhook(array $payload): bool
    {
        // SEPAY sends the transfer content in "content"/"description" and the
        // amount in "transferAmount". Be tolerant of field naming.
        $content = (string) ($payload['content'] ?? $payload['description'] ?? '');
        $amount = (float) ($payload['transferAmount'] ?? $payload['amount'] ?? 0);

        $code = $this->extractTransactionCode($content);

        if (! $code) {
            Log::warning('SEPAY webhook: no transaction code found', ['content' => $content]);

            return false;
        }

        return DB::transaction(function () use ($code, $amount, $payload): bool {
            /** @var PaymentTransaction|null $transaction */
            $transaction = PaymentTransaction::where('transaction_code', $code)
                ->lockForUpdate()
                ->first();

            if (! $transaction) {
                Log::warning('SEPAY webhook: transaction code not found', ['code' => $code]);

                return false;
            }

            if ($transaction->status === 'completed') {
                // Already processed — idempotent no-op.
                return false;
            }

            // Guard against an underpayment / mismatched amount.
            if ($amount > 0 && $amount + 0.01 < (float) $transaction->amount) {
                $transaction->update([
                    'status' => 'failed',
                    'raw_response' => json_encode($payload, JSON_UNESCAPED_UNICODE),
                ]);
                Log::warning('SEPAY webhook: amount mismatch', [
                    'code' => $code,
                    'expected' => $transaction->amount,
                    'received' => $amount,
                ]);

                return false;
            }

            $transaction->update([
                'status' => 'completed',
                'raw_response' => json_encode($payload, JSON_UNESCAPED_UNICODE),
            ]);

            User::where('id', $transaction->user_id)->increment('balance', $transaction->amount);

            return true;
        });
    }

    /**
     * Pull a "NAP..." code out of an arbitrary transfer description.
     */
    private function extractTransactionCode(string $content): ?string
    {
        if (preg_match('/NAP[A-Z0-9]{8}/i', $content, $matches)) {
            return Str::upper($matches[0]);
        }

        return null;
    }
}
