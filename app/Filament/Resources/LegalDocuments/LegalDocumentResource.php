<?php

namespace App\Filament\Resources\LegalDocuments;

use App\ContentStatus;
use App\Filament\Forms\Components\SeoSection;
use App\Filament\Resources\LegalDocuments\Pages\CreateLegalDocument;
use App\Filament\Resources\LegalDocuments\Pages\EditLegalDocument;
use App\Filament\Resources\LegalDocuments\Pages\ListLegalDocuments;
use App\Models\LegalDocument;
use App\Support\RichContentNormalizer;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use UnitEnum;

class LegalDocumentResource extends Resource
{
    protected static ?string $model = LegalDocument::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string|UnitEnum|null $navigationGroup = 'Văn bản pháp luật';

    protected static ?string $navigationLabel = 'Thư viện văn bản';

    protected static ?int $navigationSort = 1;

    public static function getModelLabel(): string
    {
        return 'Văn bản / Mục luật';
    }

    public static function getPluralModelLabel(): string
    {
        return 'Văn bản pháp luật';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Cấu trúc cây & Thông tin chung')
                    ->description('Để trống "Thuộc văn bản / mục cha" nếu đây là Văn bản gốc (Luật, Nghị định, Thông tư...). Chọn mục cha để tạo Chương, Mục, Điều hoặc Phụ lục con giống GitBook.')
                    ->components([
                        Select::make('parent_id')
                            ->label('Thuộc văn bản / mục cha')
                            ->options(fn (?LegalDocument $record): array => self::hierarchicalParentOptions($record?->id))
                            ->searchable()
                            ->placeholder('— Văn bản gốc (cấp cao nhất) —')
                            ->default(fn (): ?int => request()->integer('parent_id') ?: null)
                            ->live(),
                        Select::make('group_label')
                            ->label('Nhóm văn bản (hiển thị trên sidebar)')
                            ->options(LegalDocument::GROUP_OPTIONS)
                            ->searchable()
                            ->placeholder('Chọn nhóm (VD: Luật, Nghị định, Thông tư...)')
                            ->visible(fn (callable $get): bool => blank($get('parent_id'))),
                        TextInput::make('title')
                            ->label('Tiêu đề văn bản / Chương / Mục / Điều')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (string $operation, ?string $state, callable $set, callable $get): void {
                                if ($operation === 'create' || blank($get('slug'))) {
                                    $set('slug', Str::slug((string) $state));
                                }
                                if (blank($get('meta_title'))) {
                                    $set('meta_title', $state);
                                }
                                if (blank($get('og_title'))) {
                                    $set('og_title', $state);
                                }
                            }),
                        TextInput::make('slug')
                            ->label('Đường dẫn tĩnh (Slug)')
                            ->required()
                            ->maxLength(255)
                            ->unique(LegalDocument::class, 'slug', ignoreRecord: true)
                            ->helperText('URL hiển thị: /van-ban-phap-luat/{slug}'),
                        TextInput::make('sort_order')
                            ->label('Thứ tự sắp xếp')
                            ->numeric()
                            ->default(0)
                            ->helperText('Số nhỏ hiển thị trước trong cùng cấp.'),
                        Select::make('status')
                            ->label('Trạng thái')
                            ->options(ContentStatus::class)
                            ->default(ContentStatus::Published->value)
                            ->required(),
                        DateTimePicker::make('published_at')
                            ->label('Ngày xuất bản')
                            ->default(now()),
                        TextInput::make('view_count')
                            ->label('Lượt xem')
                            ->numeric()
                            ->minValue(0)
                            ->default(0),
                    ])->columns(2),

                Section::make('Thông tin pháp lý (tùy chọn)')
                    ->description('Điền thông tin số hiệu, cơ quan ban hành và thời hạn hiệu lực cho văn bản gốc.')
                    ->collapsed(fn (?LegalDocument $record): bool => filled($record?->parent_id))
                    ->components([
                        TextInput::make('document_number')
                            ->label('Số hiệu văn bản')
                            ->placeholder('VD: 46/2026/QH16, 45/2022/NĐ-CP')
                            ->maxLength(100),
                        TextInput::make('issuing_agency')
                            ->label('Cơ quan ban hành')
                            ->placeholder('VD: Quốc hội, Chính phủ, Bộ TN&MT')
                            ->maxLength(150),
                        DatePicker::make('issued_date')
                            ->label('Ngày ban hành')
                            ->displayFormat('d/m/Y'),
                        DatePicker::make('effective_date')
                            ->label('Ngày có hiệu lực')
                            ->displayFormat('d/m/Y'),
                        Select::make('effective_status')
                            ->label('Tình trạng hiệu lực')
                            ->options(LegalDocument::EFFECTIVE_STATUS_OPTIONS)
                            ->placeholder('Chọn tình trạng hiệu lực'),
                    ])->columns(2),

                Section::make('Nội dung văn bản')
                    ->components([
                        Textarea::make('excerpt')
                            ->label('Tóm tắt ngắn / Ghi chú đầu trang')
                            ->rows(3)
                            ->columnSpanFull()
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (?string $state, callable $set, callable $get): void {
                                if (filled($state)) {
                                    $clean = Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($state))), 160, '');
                                    if (blank($get('meta_description'))) {
                                        $set('meta_description', $clean);
                                    }
                                    if (blank($get('og_description'))) {
                                        $set('og_description', $clean);
                                    }
                                }
                            }),
                        RichEditor::make('content')
                            ->label('Nội dung chi tiết')
                            ->formatStateUsing(fn (?string $state): ?string => RichContentNormalizer::normalize($state))
                            ->columnSpanFull()
                            ->fileAttachmentsDisk('public')
                            ->fileAttachmentsDirectory('uploads/legal-documents/content')
                            ->fileAttachmentsVisibility('public')
                            ->fileAttachmentsAcceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->fileAttachmentsMaxSize(10240),
                    ]),

                Section::make('Tài liệu PDF đính kèm')
                    ->description('Tải lên file PDF gốc của văn bản để người đọc có thể xem trực tiếp và tải về.')
                    ->components([
                        FileUpload::make('pdf_file')
                            ->label('Tập tin PDF')
                            ->disk('public')
                            ->acceptedFileTypes(['application/pdf'])
                            ->directory('uploads/legal-documents')
                            ->maxSize(51200)
                            ->openable()
                            ->downloadable()
                            ->columnSpanFull(),
                    ]),

                SeoSection::make(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label('Tiêu đề')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->limit(60)
                    ->description(fn (LegalDocument $record): ?string => $record->parent
                        ? 'Thuộc: '.$record->parent->title
                        : ($record->document_number ? 'Số hiệu: '.$record->document_number : null)),
                TextColumn::make('group_label')
                    ->label('Nhóm')
                    ->badge()
                    ->color('success')
                    ->placeholder('Mục con')
                    ->sortable(),
                TextColumn::make('effective_status')
                    ->label('Hiệu lực')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'Còn hiệu lực' => 'success',
                        'Sắp có hiệu lực' => 'info',
                        'Sửa đổi, bổ sung' => 'warning',
                        'Hết hiệu lực' => 'danger',
                        default => 'gray',
                    })
                    ->placeholder('—'),
                IconColumn::make('pdf_file')
                    ->label('PDF')
                    ->boolean()
                    ->trueIcon(Heroicon::OutlinedDocumentArrowDown)
                    ->falseIcon(null)
                    ->color('danger')
                    ->alignCenter(),
                TextColumn::make('sort_order')
                    ->label('Thứ tự')
                    ->numeric()
                    ->sortable()
                    ->alignCenter(),
                TextColumn::make('status')
                    ->label('Trạng thái')
                    ->badge(),
                TextColumn::make('updated_at')
                    ->label('Cập nhật')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('root_only')
                    ->label('Cấp hiển thị')
                    ->placeholder('Tất cả (gốc & mục con)')
                    ->trueLabel('Chỉ văn bản gốc')
                    ->falseLabel('Chỉ Chương / Mục / Điều con')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereNull('parent_id'),
                        false: fn (Builder $query): Builder => $query->whereNotNull('parent_id'),
                        blank: fn (Builder $query): Builder => $query,
                    ),
                SelectFilter::make('group_label')
                    ->label('Nhóm văn bản')
                    ->options(LegalDocument::GROUP_OPTIONS),
                SelectFilter::make('effective_status')
                    ->label('Tình trạng hiệu lực')
                    ->options(LegalDocument::EFFECTIVE_STATUS_OPTIONS),
                SelectFilter::make('status')
                    ->label('Trạng thái')
                    ->options(ContentStatus::class),
            ])
            ->defaultSort('sort_order')
            ->recordActions([
                Action::make('add_child')
                    ->label('Thêm mục con')
                    ->icon(Heroicon::OutlinedPlusCircle)
                    ->color('success')
                    ->url(fn (LegalDocument $record): string => self::getUrl('create', ['parent_id' => $record->id])),
                Action::make('view_public')
                    ->label('Xem')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->color('gray')
                    ->url(fn (LegalDocument $record): string => route('legal-documents.show', $record->slug))
                    ->openUrlInNewTab(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLegalDocuments::route('/'),
            'create' => CreateLegalDocument::route('/create'),
            'edit' => EditLegalDocument::route('/{record}/edit'),
        ];
    }

    /**
     * @return array<int, string>
     */
    private static function hierarchicalParentOptions(?int $excludeId = null): array
    {
        $all = LegalDocument::query()
            ->select(['id', 'parent_id', 'title', 'sort_order'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $childrenByParent = [];
        foreach ($all as $doc) {
            $childrenByParent[$doc->parent_id ?? 0][] = $doc;
        }

        $options = [];
        $walk = function (int $parentId, int $depth) use (&$walk, &$options, $childrenByParent, $excludeId): void {
            foreach ($childrenByParent[$parentId] ?? [] as $doc) {
                if ($excludeId !== null && $doc->id === $excludeId) {
                    continue;
                }

                $prefix = $depth > 0 ? str_repeat('— ', $depth) : '';
                $options[$doc->id] = $prefix.$doc->title;
                $walk($doc->id, $depth + 1);
            }
        };

        $walk(0, 0);

        return $options;
    }
}
