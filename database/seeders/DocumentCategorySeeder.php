<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DocumentCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            ['id' => 1, 'title' => 'Policy', 'description' => 'Company guidlines'],
            ['id' => 2, 'title' => 'Report', 'description' => 'Data analysis and summaries'],
            ['id' => 3, 'title' => 'Template', 'description' => 'Standardized files'],
            ['id' => 4, 'title' => 'Guide', 'description' => 'How-to documents'],
            ['id' => 5, 'title' => 'Form', 'description' => 'Fillable documents'],
            ['id' => 6, 'title' => 'Other', 'description' => 'Miscellaneous files'],
        ];
        
        foreach ($categories as $cat) {
            \App\Models\DocumentCategory::updateOrCreate(['id'=>$cat['id']], $cat);
        }
    }
}
