<?php

namespace App\Filament\Forms\Components;

use Closure;
use Filament\Forms\Components\FileUpload;
use League\Flysystem\UnableToReadFile;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class ThumbnailUpload
{
    public static function make(string $label, string $directory): FileUpload
    {
        return FileUpload::make('thumbnail')
            ->label($label)
            ->rule('bail')
            ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                if (! $value instanceof TemporaryUploadedFile) {
                    return;
                }

                try {
                    $stream = $value->readStream();
                } catch (UnableToReadFile) {
                    $stream = null;
                }

                if (! is_resource($stream)) {
                    $fail('Không đọc được ảnh tạm. Vui lòng tải lại ảnh trước khi lưu.');

                    return;
                }

                fclose($stream);
            })
            ->image()
            ->disk('public')
            ->directory($directory)
            ->imageAspectRatio('16:9')
            ->automaticallyOpenImageEditorForAspectRatio()
            ->imageEditor()
            ->maxSize(10240);
    }
}
