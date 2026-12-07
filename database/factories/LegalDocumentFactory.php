<?php

namespace Database\Factories;

use App\ContentStatus;
use App\Models\LegalDocument;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<LegalDocument>
 */
class LegalDocumentFactory extends Factory
{
    protected $model = LegalDocument::class;

    public function definition(): array
    {
        $title = $this->faker->unique()->sentence(5);

        return [
            'parent_id' => null,
            'group_label' => 'Luật',
            'document_number' => $this->faker->numberBetween(10, 99).'/2026/QH16',
            'title' => $title,
            'slug' => Str::slug($title),
            'excerpt' => $this->faker->sentence(12),
            'content' => '<h2>Điều 1. Phạm vi điều chỉnh</h2><p>'.$this->faker->paragraph(3).'</p><h2>Điều 2. Đối tượng áp dụng</h2><p>'.$this->faker->paragraph(3).'</p>',
            'pdf_file' => null,
            'issuing_agency' => 'Quốc hội',
            'issued_date' => now()->subMonths(2)->toDateString(),
            'effective_date' => now()->subMonth()->toDateString(),
            'effective_status' => 'Còn hiệu lực',
            'sort_order' => 0,
            'status' => ContentStatus::Published->value,
            'published_at' => now()->subDay(),
            'view_count' => 0,
            'robots' => 'index,follow',
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (): array => [
            'status' => ContentStatus::Draft->value,
        ]);
    }
}
