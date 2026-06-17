<?php

namespace App\Services\AI;

interface AIProvider
{
    /**
     * Phase 1 — assess the complexity of an automation idea.
     *
     * @return array{complexity: string, reason: string}
     */
    public function analyzeComplexity(string $idea): array;

    /**
     * Phase 2 — generate the n8n workflow JSON + a Markdown setup guide.
     *
     * @return array{json: string, guide: string}
     */
    public function generateWorkflow(string $idea): array;
}
