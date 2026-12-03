<?php

namespace App\Models;

use App\ContentStatus;
use App\Models\Concerns\HasPublicationStatus;
use App\Models\Concerns\HasSeoAttributes;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory;

    use HasPublicationStatus;
    use HasSeoAttributes;

    /** @var array<string, string> */
    public const array CATEGORIES = [
        'giay-phep' => 'Giấy phép Môi trường',
        'dtm' => 'Báo cáo ĐTM',
        'khi-nha-kinh' => 'Khí nhà kính & ESG',
        'xu-ly-nuoc' => 'Xử lý Nước & Khí thải',
        'quan-trac' => 'Quan trắc Môi trường',
    ];

    protected $fillable = [
        'title', 'slug', 'category', 'client', 'location', 'summary', 'content', 'thumbnail',
        'completed_at', 'status', 'view_count', 'tags', 'rating_average', 'rating_count', 'is_featured', 'published_at', 'meta_title',
        'meta_description', 'canonical_url', 'robots', 'og_title', 'og_description',
        'og_image', 'twitter_title', 'twitter_description', 'twitter_image',
    ];

    protected $attributes = ['status' => ContentStatus::Draft->value, 'robots' => 'index,follow'];

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'completed_at' => 'date',
            'view_count' => 'integer',
            'tags' => 'array',
            'rating_average' => 'decimal:1',
            'rating_count' => 'integer',
        ];
    }

    public function getCategoryLabelAttribute(): string
    {
        if (blank($this->category)) {
            return 'Dự án';
        }

        return self::CATEGORIES[$this->category] ?? $this->category;
    }
}
