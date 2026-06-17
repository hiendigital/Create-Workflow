<?php

namespace App\Services\AI;

use App\Exceptions\WorkflowGenerationException;
use Illuminate\Support\Str;

abstract class AbstractAIProvider implements AIProvider
{
    protected const VALID_COMPLEXITIES = ['easy', 'medium', 'hard'];

    /**
     * Send a single-turn request to the provider and return the assistant's
     * plain-text reply. Implemented per-provider (Anthropic vs OpenAI wire format).
     */
    abstract protected function complete(string $systemPrompt, string $userPrompt): string;

    public function analyzeComplexity(string $idea): array
    {
        $system = <<<'PROMPT'
You are an expert n8n automation architect. Assess the complexity of the user's
automation idea and classify it into exactly one of: easy, medium, hard.

Guidelines:
- easy: simple trigger + 1-3 basic nodes, no complex conditions.
- medium: 4-6 nodes, simple if/else logic, standard integrations.
- hard: more than 6 nodes, loops, data parsing, or complex API structures.

Respond with ONLY a valid JSON object, no markdown fences, in this exact shape:
{"complexity": "easy|medium|hard", "reason": "one short sentence in Vietnamese"}
PROMPT;

        $raw = $this->complete($system, $idea);
        $data = $this->decodeJsonObject($raw);

        $complexity = strtolower((string) ($data['complexity'] ?? ''));
        if (! in_array($complexity, self::VALID_COMPLEXITIES, true)) {
            throw new WorkflowGenerationException('AI returned an invalid complexity value.');
        }

        return [
            'complexity' => $complexity,
            'reason' => (string) ($data['reason'] ?? ''),
        ];
    }

    public function generateWorkflow(string $idea): array
    {
        $system = <<<'PROMPT'
You are an expert n8n automation architect. Generate a complete, valid n8n
workflow that can be imported directly into n8n (File > Import from File), plus a
step-by-step setup guide.

Respond with ONLY a valid JSON object, no markdown fences, in this exact shape:
{
  "workflow": { ... a valid n8n workflow export object with "nodes" and "connections" ... },
  "guide": "a clear step-by-step setup guide in Vietnamese, in Markdown, explaining how to import the workflow and configure credentials, webhooks and settings"
}

The "workflow" value MUST be a JSON object (not a string) that conforms to the n8n
workflow export schema, including a top-level "nodes" array and a "connections" object.
PROMPT;

        $raw = $this->complete($system, $idea);
        $data = $this->decodeJsonObject($raw);

        if (! isset($data['workflow']) || ! is_array($data['workflow'])) {
            throw new WorkflowGenerationException('AI response did not contain a valid workflow object.');
        }

        $json = json_encode($data['workflow'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        // Defensive: ensure the encoded workflow is itself valid JSON.
        if ($json === false || json_decode($json) === null) {
            throw new WorkflowGenerationException('Generated workflow JSON is invalid.');
        }

        $guide = trim((string) ($data['guide'] ?? ''));
        if ($guide === '') {
            $guide = 'Nhập file JSON vào n8n qua menu **Import from File** rồi cấu hình thông tin xác thực cho các node.';
        }

        return ['json' => $json, 'guide' => $guide];
    }

    /**
     * Decode a JSON object from a model reply, tolerating ```json fences or
     * surrounding prose by extracting the first {...} block.
     *
     * @return array<string, mixed>
     */
    protected function decodeJsonObject(string $raw): array
    {
        $text = trim($raw);

        // Strip markdown code fences if present.
        if (Str::startsWith($text, '```')) {
            $text = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $text);
        }

        $decoded = json_decode($text, true);

        if (! is_array($decoded)) {
            // Fall back to extracting the outermost { ... } span.
            $start = strpos($text, '{');
            $end = strrpos($text, '}');
            if ($start !== false && $end !== false && $end > $start) {
                $decoded = json_decode(substr($text, $start, $end - $start + 1), true);
            }
        }

        if (! is_array($decoded)) {
            throw new WorkflowGenerationException('Could not parse the AI response as JSON.');
        }

        return $decoded;
    }
}
