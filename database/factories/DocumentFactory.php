<?php

namespace Database\Factories;

use App\Models\Document;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Document>
 */
class DocumentFactory extends Factory
{
    protected $model = Document::class;

    public function definition(): array
    {
        return [
            'name' => fake()->word().'.pdf',
            'category' => 'HR',
            'upload_date' => now()->format('Y-m-d'),
            'size' => '1.0 MB',
            'file_url' => 'http://localhost/storage/documents/test.pdf',
            'storage_path' => 'documents/'.fake()->uuid().'_test.pdf',
        ];
    }
}
