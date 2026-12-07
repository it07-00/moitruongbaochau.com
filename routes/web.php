<?php

use App\Http\Controllers\Frontend\ContactController;
use App\Http\Controllers\Frontend\CtaTrackingController;
use App\Http\Controllers\Frontend\EnvironmentSurveyController;
use App\Http\Controllers\Frontend\GhgDeclarationController;
use App\Http\Controllers\Frontend\GhgServiceLandingController;
use App\Http\Controllers\Frontend\HomeController;
use App\Http\Controllers\Frontend\LegacyRedirectController;
use App\Http\Controllers\Frontend\LegalDocumentController;
use App\Http\Controllers\Frontend\PageController;
use App\Http\Controllers\Frontend\PostController;
use App\Http\Controllers\Frontend\ProjectController;
use App\Http\Controllers\Frontend\RecruitmentController;
use App\Http\Controllers\Frontend\RobotsController;
use App\Http\Controllers\Frontend\SearchController;
use App\Http\Controllers\Frontend\ServiceController;
use App\Http\Controllers\Frontend\SitemapController;
use App\Models\Service;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/gioi-thieu', [PageController::class, 'about'])->name('about');
Route::get('/ho-so-nang-luc', [PageController::class, 'capabilityProfile'])->name('capability-profile');
Route::get('/ho-so-nang-luc/tai-lieu.pdf', [PageController::class, 'capabilityPdf'])->name('capability-profile.pdf');
Route::get('/form-bao-cao-cong-tac-bvmt-2026', [EnvironmentSurveyController::class, 'index'])->name('bvmt.index');
Route::post('/form-bao-cao-cong-tac-bvmt-2026', [EnvironmentSurveyController::class, 'store'])->middleware('throttle:30,1')->name('bvmt.start');
Route::prefix('/form-bao-cao-cong-tac-bvmt-2026')->name('bvmt.')->group(function (): void {
    Route::get('/buoc/{step}', [EnvironmentSurveyController::class, 'show'])->whereNumber('step')->name('step');
    Route::post('/buoc/{step}', [EnvironmentSurveyController::class, 'store'])->whereNumber('step')->middleware('throttle:30,1')->name('save');
    Route::get('/files/{file}', [EnvironmentSurveyController::class, 'downloadCurrent'])->name('file');
    Route::delete('/files/{file}', [EnvironmentSurveyController::class, 'deleteCurrent'])->middleware('throttle:30,1')->name('file.delete');
});
Route::prefix('/khao-sat/{survey:token}')->name('bvmt.')->group(function (): void {
    Route::get('/', [EnvironmentSurveyController::class, 'resume'])->name('show');
    Route::get('/buoc/{step}', [EnvironmentSurveyController::class, 'resume'])->whereNumber('step')->name('legacy.step');
});
Route::middleware(['auth', 'admin'])->prefix('/admin/khao-sat-bvmt/{survey}')->name('bvmt.admin.')->group(function (): void {
    Route::get('/open', [EnvironmentSurveyController::class, 'resume'])->name('resume');
    Route::get('/export', [EnvironmentSurveyController::class, 'export'])->name('export');
    Route::get('/download-files', [EnvironmentSurveyController::class, 'archive'])->name('archive');
    Route::get('/files/{file}', [EnvironmentSurveyController::class, 'download'])->name('file');
});
Route::get('/trang/{slug}', [PageController::class, 'show'])->name('pages.show');
Route::get('/dich-vu', [ServiceController::class, 'index'])->name('services.index');
Route::get('/dich-vu/{slug}', [ServiceController::class, 'show'])->name('services.show');
Route::get('/form-khai-bao-kiem-ke-khi-nha-kinh-2026', [GhgDeclarationController::class, 'show'])->name('ghg-form.index');
Route::get('/form-khai-bao-kiem-ke-khi-nha-kinh-2026/buoc/{step}', [GhgDeclarationController::class, 'show'])->whereNumber('step')->name('ghg-form.step');
Route::post('/form-khai-bao-kiem-ke-khi-nha-kinh-2026/buoc/{step}', [GhgDeclarationController::class, 'store'])->whereNumber('step')->middleware('throttle:30,1')->name('ghg-form.save');
Route::get('/admin/ghg-declarations/{declaration}/chung-tu/{evidence}', [GhgDeclarationController::class, 'download'])->whereNumber('evidence')->middleware('auth')->name('ghg-form.evidence');
foreach (Service::DECLARATION_ROUTES as $slug => $routeName) {
    Route::get('/'.$slug, [ServiceController::class, 'show'])->defaults('slug', $slug)->name($routeName);
}
Route::get('/tin-tuc', [PostController::class, 'index'])->name('posts.index');
Route::get('/tin-tuc/{slug}/tai-lieu.pdf', [PostController::class, 'pdf'])->name('posts.pdf');
Route::get('/tin-tuc/{slug}', [PostController::class, 'show'])->name('posts.show');
Route::prefix('/van-ban-phap-luat')->name('legal-documents.')->group(function (): void {
    Route::get('/', [LegalDocumentController::class, 'index'])->name('index');
    Route::get('/tim-kiem', [LegalDocumentController::class, 'search'])->middleware('throttle:60,1')->name('search');
    Route::get('/{slug}/tai-lieu.pdf', [LegalDocumentController::class, 'pdf'])->name('pdf');
    Route::get('/{slug}.md', [LegalDocumentController::class, 'markdown'])->name('markdown');
    Route::get('/{slug}', [LegalDocumentController::class, 'show'])->name('show');
});
Route::get('/du-an', [ProjectController::class, 'index'])->name('projects.index');
Route::get('/du-an/{slug}', [ProjectController::class, 'show'])->name('projects.show');
Route::get('/tuyen-dung', [RecruitmentController::class, 'index'])->name('recruitment.index');
Route::post('/tuyen-dung/ung-tuyen', [RecruitmentController::class, 'applyGeneral'])->middleware('throttle:contact-form')->name('recruitment.apply.general');
Route::get('/tuyen-dung/{slug}', [RecruitmentController::class, 'show'])->name('recruitment.show');
Route::post('/tuyen-dung/{slug}/ung-tuyen', [RecruitmentController::class, 'apply'])->middleware('throttle:contact-form')->name('recruitment.apply');
Route::get('/lien-he', [ContactController::class, 'index'])->name('contact.index');
Route::post('/lien-he', [ContactController::class, 'store'])->middleware('throttle:contact-form')->name('contact.store');
Route::post('/cta-track', CtaTrackingController::class)->middleware('throttle:60,1')->name('cta.track');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/robots.txt', RobotsController::class)->name('robots');
Route::get('/tim-kiem', SearchController::class)->name('search');

Route::get('/dich-vu-kiem-ke-khi-nha-kinh-chuyen-nghiep-cap-nhat-quy-dinh-phap-luat-moi-nhat', [GhgServiceLandingController::class, 'index'])->name('ghg-service.index');
Route::post('/dich-vu-kiem-ke-khi-nha-kinh-chuyen-nghiep-cap-nhat-quy-dinh-phap-luat-moi-nhat', [GhgServiceLandingController::class, 'store'])->middleware('throttle:contact-form')->name('ghg-service.store');

Route::fallback(LegacyRedirectController::class);
