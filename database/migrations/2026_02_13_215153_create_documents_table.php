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
        Schema::create('documents', function (Blueprint $table) {
           $table->id();
           $table->string('title');
           $table->text('description')->nullable();
           $table->string('file_name');
           $table->string('file_path');
           $table->string('file_type')->nullable();
           $table->unsignedBigInteger('file_size')->nullable();
           $table->foreignId('category_id')->constrained('document_categories')->onDelete('cascade');
           $table->foreignId('uploaded_by')->constrained('users')->onDelete('cascade');
           $table->string('access_level')->default('public');
           $table->foreignId('department_id')->constrained()->onDelete('cascade');
           $table->integer('download_count')->default(0);
           $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
