<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class DocumentFactory extends Factory
{
    public function definition(): array
{
    return [
        'title' => $this->faker->sentence,
        'description' => $this->faker->paragraph,
        'file_name' => 'test.pdf',
        'file_path' => 'documents/test.pdf',
        'file_type' => 'application/pdf',
        'file_size' => 12345,
        'department_id' => 1,
        'category_id' => \Illuminate\Support\Facades\DB::table('document_categories')->first()->id ?? 1,
        'access_level' => 'public',
        'download_count' => 0,
        'uploaded_by' => 1, 
    ];
}
}
