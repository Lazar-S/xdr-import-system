<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_failures', function (Blueprint $table) {
            $table->id();

            $table->foreignId('import_batch_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->unsignedInteger('line_number');
            $table->longText('raw_record');
            $table->text('error_message');

            $table->timestamps();

            $table->unique(['import_batch_id', 'line_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_failures');
    }
};
