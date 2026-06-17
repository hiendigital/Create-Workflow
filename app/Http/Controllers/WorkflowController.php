<?php

namespace App\Http\Controllers;

use App\Exceptions\WorkflowGenerationException;
use App\Models\Workflow;
use App\Services\AI\AIProviderFactory;
use App\Services\PricingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WorkflowController extends Controller
{
    public function __construct(
        private readonly AIProviderFactory $providers,
        private readonly PricingService $pricing,
    ) {
    }

    public function index(): View
    {
        return view('workflow.generate');
    }

    /**
     * Phase 1 — analyse the idea and quote a price. No balance is deducted.
     */
    public function analyze(Request $request): JsonResponse
    {
        $data = $request->validate([
            'prompt_idea' => ['required', 'string', 'min:10', 'max:5000'],
        ]);

        try {
            $analysis = $this->providers->make()->analyzeComplexity($data['prompt_idea']);
        } catch (WorkflowGenerationException $e) {
            Log::error('Workflow analysis failed', ['message' => $e->getMessage()]);

            return response()->json([
                'message' => 'Không thể phân tích ý tưởng lúc này. Vui lòng thử lại sau.',
            ], 422);
        } catch (\Throwable $e) {
            Log::error('Workflow analysis error', ['message' => $e->getMessage()]);

            return response()->json([
                'message' => 'Đã xảy ra lỗi khi phân tích. Vui lòng thử lại sau.',
            ], 500);
        }

        $cost = $this->pricing->costFor($analysis['complexity']);

        return response()->json([
            'complexity' => $analysis['complexity'],
            'complexity_label' => $this->pricing->label($analysis['complexity']),
            'reason' => $analysis['reason'],
            'cost' => $cost,
            'balance' => (float) $request->user()->balance,
            'sufficient' => (float) $request->user()->balance >= $cost,
        ]);
    }

    /**
     * Phase 2 — deduct the fee and generate the workflow. The balance deduction
     * and workflow insert run in one transaction; an AI failure rolls it back.
     */
    public function generate(Request $request): JsonResponse
    {
        $data = $request->validate([
            'prompt_idea' => ['required', 'string', 'min:10', 'max:5000'],
            'complexity' => ['required', 'in:easy,medium,hard'],
        ]);

        $cost = $this->pricing->costFor($data['complexity']);
        $provider = $this->providers->make();

        try {
            $workflow = DB::transaction(function () use ($request, $data, $cost, $provider): Workflow {
                $user = $request->user();

                // Lock the row and re-check the balance to avoid race conditions.
                $locked = $user->newQuery()->whereKey($user->getKey())->lockForUpdate()->first();

                if ((float) $locked->balance < $cost) {
                    throw new WorkflowGenerationException('INSUFFICIENT_BALANCE');
                }

                // Deduct first; the AI call below may throw and roll this back.
                $locked->decrement('balance', $cost);

                $result = $provider->generateWorkflow($data['prompt_idea']);

                return $locked->workflows()->create([
                    'prompt_idea' => $data['prompt_idea'],
                    'estimated_complexity' => $data['complexity'],
                    'cost' => $cost,
                    'json_data' => $result['json'],
                    'guide_markdown' => $result['guide'],
                ]);
            });
        } catch (WorkflowGenerationException $e) {
            if ($e->getMessage() === 'INSUFFICIENT_BALANCE') {
                return response()->json([
                    'message' => 'Số dư không đủ để tạo workflow này. Vui lòng nạp thêm tiền.',
                ], 422);
            }

            Log::error('Workflow generation failed', ['message' => $e->getMessage()]);

            return response()->json([
                'message' => 'Tạo workflow thất bại, số tiền đã được hoàn lại. Vui lòng thử lại.',
            ], 422);
        } catch (\Throwable $e) {
            Log::error('Workflow generation error', ['message' => $e->getMessage()]);

            return response()->json([
                'message' => 'Đã xảy ra lỗi trong quá trình tạo. Số tiền không bị trừ. Vui lòng thử lại.',
            ], 500);
        }

        return response()->json([
            'workflow_id' => $workflow->id,
            'guide_html' => \Illuminate\Support\Str::markdown($workflow->guide_markdown),
            'cost' => (float) $workflow->cost,
            'balance' => (float) $request->user()->fresh()->balance,
            'download_url' => route('workflow.download', $workflow),
        ]);
    }

    /**
     * Stream the generated workflow as a downloadable .json file.
     */
    public function download(Request $request, Workflow $workflow): StreamedResponse
    {
        abort_unless($workflow->user_id === $request->user()->id, 403);

        $filename = "n8n_workflow_{$workflow->id}.json";

        return response()->streamDownload(function () use ($workflow) {
            echo $workflow->json_data;
        }, $filename, [
            'Content-Type' => 'application/json',
        ]);
    }
}
