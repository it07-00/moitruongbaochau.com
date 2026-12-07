<?php

namespace App\Models;

use App\ContentStatus;
use App\Models\Concerns\HasPublicationStatus;
use App\Models\Concerns\HasSeoAttributes;
use Database\Factories\LegalDocumentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LegalDocument extends Model
{
    /** @use HasFactory<LegalDocumentFactory> */
    use HasFactory;

    use HasPublicationStatus;
    use HasSeoAttributes;

    public const GROUP_OPTIONS = [
        'Luật' => 'Luật',
        'Nghị định' => 'Nghị định',
        'Thông tư' => 'Thông tư',
        'Quyết định' => 'Quyết định',
        'QCVN / TCVN' => 'QCVN / TCVN',
        'Quản lý hóa chất' => 'Quản lý hóa chất',
        'An toàn lao động' => 'An toàn lao động',
        'Tài liệu hướng dẫn' => 'Tài liệu hướng dẫn',
    ];

    public const EFFECTIVE_STATUS_OPTIONS = [
        'Còn hiệu lực' => 'Còn hiệu lực',
        'Sắp có hiệu lực' => 'Sắp có hiệu lực',
        'Sửa đổi, bổ sung' => 'Sửa đổi, bổ sung',
        'Hết hiệu lực' => 'Hết hiệu lực',
    ];

    protected $fillable = [
        'parent_id',
        'group_label',
        'document_number',
        'title',
        'slug',
        'excerpt',
        'content',
        'pdf_file',
        'issuing_agency',
        'issued_date',
        'effective_date',
        'effective_status',
        'sort_order',
        'status',
        'published_at',
        'view_count',
        'meta_title',
        'meta_description',
        'canonical_url',
        'robots',
        'og_title',
        'og_description',
        'og_image',
        'twitter_title',
        'twitter_description',
        'twitter_image',
    ];

    protected $attributes = [
        'status' => ContentStatus::Draft->value,
        'robots' => 'index,follow',
        'sort_order' => 0,
        'view_count' => 0,
    ];

    protected function casts(): array
    {
        return [
            'parent_id' => 'integer',
            'sort_order' => 'integer',
            'view_count' => 'integer',
            'issued_date' => 'date',
            'effective_date' => 'date',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function publishedChildren(): HasMany
    {
        return $this->children()->published();
    }

    public function getUrlAttribute(): string
    {
        return route('legal-documents.show', $this->slug);
    }

    public function getPdfUrlAttribute(): ?string
    {
        if (blank($this->pdf_file)) {
            return null;
        }

        if (str_starts_with($this->pdf_file, 'http://') || str_starts_with($this->pdf_file, 'https://')) {
            return $this->pdf_file;
        }

        return route('legal-documents.pdf', $this->slug);
    }

    public function getPdfDownloadUrlAttribute(): ?string
    {
        if (blank($this->pdf_file)) {
            return null;
        }

        if (str_starts_with($this->pdf_file, 'http://') || str_starts_with($this->pdf_file, 'https://')) {
            return $this->pdf_file;
        }

        return route('legal-documents.pdf', ['slug' => $this->slug, 'download' => 1]);
    }

    public function getPdfFileNameAttribute(): ?string
    {
        if (blank($this->pdf_file)) {
            return null;
        }

        return basename($this->pdf_file);
    }

    public function toMarkdown(): string
    {
        $lines = ['# '.$this->title, ''];

        $meta = array_filter([
            'Số hiệu' => $this->document_number,
            'Cơ quan ban hành' => $this->issuing_agency,
            'Ngày ban hành' => $this->issued_date?->format('d/m/Y'),
            'Ngày có hiệu lực' => $this->effective_date?->format('d/m/Y'),
            'Tình trạng' => $this->effective_status,
        ]);

        if ($meta !== []) {
            foreach ($meta as $label => $value) {
                $lines[] = '- **'.$label.':** '.$value;
            }
            $lines[] = '';
        }

        if (filled($this->excerpt)) {
            $lines[] = '> '.trim(preg_replace('/\s+/', ' ', strip_tags($this->excerpt)));
            $lines[] = '';
        }

        if (filled($this->content)) {
            $html = (string) $this->content;
            $markdown = preg_replace_callback('/<h([1-6])[^>]*>(.*?)<\/h\1>/is', function (array $matches): string {
                $level = max(2, (int) $matches[1]);
                $text = trim(html_entity_decode(strip_tags($matches[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

                return "\n\n".str_repeat('#', $level).' '.$text."\n\n";
            }, $html);
            $markdown = preg_replace('/<li[^>]*>(.*?)<\/li>/is', "- $1\n", (string) $markdown);
            $markdown = preg_replace('/<(strong|b)[^>]*>(.*?)<\/\1>/is', '**$2**', (string) $markdown);
            $markdown = preg_replace('/<(em|i)[^>]*>(.*?)<\/\1>/is', '*$2*', (string) $markdown);
            $markdown = preg_replace('/<a[^>]+href=["\']([^"\']+)["\'][^>]*>(.*?)<\/a>/is', '[$2]($1)', (string) $markdown);
            $markdown = preg_replace('/<br\s*\/?>/i', "\n", (string) $markdown);
            $markdown = preg_replace('/<\/(p|div|blockquote|tr|ul|ol)>/i', "\n\n", (string) $markdown);
            $markdown = html_entity_decode(strip_tags((string) $markdown), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $markdown = preg_replace("/\n{3,}/", "\n\n", trim($markdown));
            $lines[] = $markdown;
        }

        if ($this->pdf_url) {
            $lines[] = '';
            $lines[] = 'Tài liệu PDF: '.$this->pdf_url;
        }

        return trim(implode("\n", $lines))."\n";
    }
}
