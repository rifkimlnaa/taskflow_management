<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void { Schema::create('activities', function (Blueprint $table) { $table->id(); $table->string('type'); $table->string('description'); $table->foreignId('task_id')->nullable()->constrained()->nullOnDelete(); $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete(); $table->timestamps(); }); }
    public function down(): void { Schema::dropIfExists('activities'); }
};
