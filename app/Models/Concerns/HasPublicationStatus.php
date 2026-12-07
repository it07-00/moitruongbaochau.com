<?php

namespace App\Models\Concerns;

use App\ContentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

trait HasPublicationStatus
{
    public static function bootHasPublicationStatus(): void
    {
        static::saving(function (Model $model): void {
            $status = $model->getAttribute('status');
            $isPublished = $status === ContentStatus::Published
                || $status === ContentStatus::Published->value;

            if ($isPublished && blank($model->getAttribute('published_at'))) {
                $model->setAttribute('published_at', now());
            }
        });
    }

    protected function initializeHasPublicationStatus(): void
    {
        $this->mergeCasts([
            'status' => ContentStatus::class,
            'published_at' => 'datetime',
        ]);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('status', ContentStatus::Published->value)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }
}
