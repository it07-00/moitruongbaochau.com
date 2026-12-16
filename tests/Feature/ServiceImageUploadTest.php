<?php

namespace Tests\Feature;

use App\Filament\Resources\Services\Pages\EditService;
use App\Models\Service;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

class ServiceImageUploadTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_missing_thumbnail_is_rejected_before_checking_dimensions(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $service = Service::factory()->create();
        $component = Livewire::test(EditService::class, ['record' => $service->getRouteKey()]);
        $field = $component->instance()->form->getComponent('thumbnail');
        $upload = new TemporaryUploadedFile('expired-mimeType=image_png-size=100.png', 'local');
        $upload->delete();

        $validator = Validator::make(['thumbnail' => [$upload]], ['thumbnail' => $field->getValidationRules()]);

        $this->assertStringContainsString('tải lại ảnh', $validator->errors()->first('thumbnail'));
    }

    public function test_admin_can_replace_a_service_thumbnail(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['is_admin' => true]);
        $service = Service::factory()->create(['thumbnail' => null]);
        $replacement = UploadedFile::fake()->image('replacement.png', 1600, 900);

        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(EditService::class, ['record' => $service->getRouteKey()])
            ->fillForm(['thumbnail' => $replacement])
            ->call('save')
            ->assertHasNoFormErrors();

        $thumbnail = $service->refresh()->thumbnail;

        $this->assertNotNull($thumbnail);
        $this->assertStringStartsWith('uploads/services/', $thumbnail);
        Storage::disk('public')->assertExists($thumbnail);
    }
}
