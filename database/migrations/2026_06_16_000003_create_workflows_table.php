<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workflows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('prompt_idea');
            $table->string('estimated_complexity', 50); // easy|medium|hard
            $table->decimal('cost', 15, 2); // 100000 .. 500000
            $table->longText('json_data');     // generated n8n JSON
            $table->text('guide_markdown');    // step-by-step setup guide
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workflows');
    }
};
