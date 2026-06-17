<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SepayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SepayWebhookController extends Controller
{
    public function __construct(private readonly SepayService $sepay)
    {
    }

    public function __invoke(Request $request): JsonResponse
    {
        if (! $this->isAuthorized($request)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        try {
            $this->sepay->handleWebhook($request->all());

            // Always 200 on a processed payload so SEPAY does not retry endlessly.
            return response()->json(['success' => true]);
        } catch (\Throwable $e) {
            Log::error('SEPAY webhook processing error', [
                'message' => $e->getMessage(),
                'payload' => $request->all(),
            ]);

            return response()->json(['success' => false, 'message' => 'Processing error'], 500);
        }
    }

    /**
     * SEPAY sends "Authorization: Apikey <token>". Accept that, a bare token,
     * or a Bearer token — all compared against the configured shared secret.
     */
    private function isAuthorized(Request $request): bool
    {
        $expected = (string) config('services.sepay.webhook_token');

        if ($expected === '') {
            return false;
        }

        $header = (string) $request->header('Authorization', '');
        $provided = preg_replace('/^(Apikey|Bearer)\s+/i', '', $header);

        return hash_equals($expected, trim($provided));
    }
}
