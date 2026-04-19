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
        Schema::create('workflow_version_histories', function (Blueprint $table) {
            $table->ulid('id')->primary(); 
            
            $table->foreignUlid('workflow_id')->constrained()->cascadeOnDelete();
            $table->integer('version_number');
            $table->foreignUlid('tenant_id')->constrained()->cascadeOnDelete();
            
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->json('definition');
            $table->timestamps();

            $table->unique(['workflow_id', 'version_number']); 
            $table->index(['tenant_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('workflow_version_histories');
    }
};
