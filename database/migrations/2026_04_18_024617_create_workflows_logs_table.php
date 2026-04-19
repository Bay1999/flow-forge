<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('workflow_logs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('workflow_run_id')->constrained()->cascadeOnDelete();
            $table->string('node_id'); 
            $table->enum('status', ['running', 'success', 'failed']);
            $table->text('error_message')->nullable();
            $table->json('output_data')->nullable();
            $table->timestamp('created_at')->useCurrent(); 
            
            $table->index('workflow_run_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('workflow_logs');
    }
};
