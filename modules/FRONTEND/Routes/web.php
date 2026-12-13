<?php

use Illuminate\Support\Facades\Route;
use Modules\FRONTEND\Http\Controllers\AdminArticleController;
use Modules\FRONTEND\Http\Controllers\AdminHealthPackageController;
use Modules\FRONTEND\Http\Controllers\AdminNavItemController;
use Modules\FRONTEND\Http\Controllers\AdminPartnerController;
use Modules\FRONTEND\Http\Controllers\AdminSiteStatController;
use Modules\FRONTEND\Http\Controllers\AdminTestimonialController;
use Modules\FRONTEND\Http\Controllers\AdminCareTeamController;
use Modules\FRONTEND\Http\Controllers\AdminCareTeamMemberController;
use Modules\FRONTEND\Http\Controllers\AdminCriticalCareController;
use Modules\FRONTEND\Http\Controllers\AdminEmergencyServiceController;
use Modules\FRONTEND\Http\Controllers\AdminPageCopyController;
use Modules\FRONTEND\Http\Controllers\ArticleController;
use Modules\FRONTEND\Http\Controllers\CentreController;
use Modules\FRONTEND\Http\Controllers\CriticalCareController;
use Modules\FRONTEND\Http\Controllers\FrontAppointmentController;
use Modules\FRONTEND\Http\Controllers\FrontCentreController;
use Modules\FRONTEND\Http\Controllers\FrontDepartmentController;
use Modules\FRONTEND\Http\Controllers\FrontDoctorController;
use Modules\FRONTEND\Http\Controllers\FrontHealthPackageController;
use Modules\FRONTEND\Http\Controllers\HomePageController;
use Modules\FRONTEND\Http\Controllers\LocaleController;
use Modules\FRONTEND\Http\Controllers\PageController;
use Modules\FRONTEND\Http\Controllers\SitePageController;
use Modules\FRONTEND\Http\Controllers\SearchController;

/*
|--------------------------------------------------------------------------
| FRONTEND module — public site
|--------------------------------------------------------------------------
|
| Every route renders an Inertia page whose props are assembled by a
| service in this module. Nothing on these pages is hard-coded; an empty
| database renders the layout with empty states rather than errors.
|
*/

Route::middleware(['web'])->group(function (): void {

    /* ------------------------------- Home ------------------------------- */
    Route::get('/', [HomePageController::class, 'index'])->name('home');

    Route::get('/search', SearchController::class)->name('search');
    Route::post('/locale', [LocaleController::class, 'update'])->name('locale.update');

    /* ----------------------------- Doctors ------------------------------ */
    Route::get('/find-doctor', [FrontDoctorController::class, 'index'])->name('find-doctor');
    Route::get('/doctors/profile/{slug}', [FrontDoctorController::class, 'profile'])
        ->name('doctor-profile');

    // Booking requests from the four-step form on a profile. Kept under the
    // doctors block because the slot being booked belongs to one.
    Route::post('/appointments', [FrontDoctorController::class, 'storeAppointment'])
        ->name('appointments.store');

    /* --------------------------- Booking journey ------------------------ */
    // The full multi-step flow. Steps 1-3 only browse; the final step
    // posts to the same store endpoint used by the profile form.
    // /appointment (singular) is what the design links to and what people
    // type, so it lands on the journey rather than 404ing. Named
    // appointment.start to stay clear of the admin appointment.* group.
    Route::get('/appointment', fn () => redirect()->route('appointments.book'))
        ->name('appointment.start');
    Route::get('/appointments/book', [FrontAppointmentController::class, 'index'])
        ->name('appointments.book');
    Route::get('/appointments/doctors', [FrontAppointmentController::class, 'doctors'])
        ->name('appointments.doctors');

    // The journey submits here rather than to appointments.store: that
    // endpoint is the profile form's and requires consultation_type and
    // patient_type, which this form does not send.
    Route::post('/appointments/book', [FrontAppointmentController::class, 'store'])
        ->name('appointments.book.store');

    /* --------------------------- Departments ---------------------------- */
    Route::get('/departments', [FrontDepartmentController::class, 'index'])->name('departments');
    Route::get('/departments/{slug}', [FrontDepartmentController::class, 'single'])
        ->name('departments.single');

    Route::get('/health-packages', [FrontHealthPackageController::class, 'index'])->name('health-packages');
    Route::get('/health-packages/{healthPackage}', [FrontHealthPackageController::class, 'show'])
        ->name('health-packages.show');

    /* -------------------------- News and blogs -------------------------- */
    Route::get('/news', [ArticleController::class, 'news'])->name('news');
    Route::get('/blogs', [ArticleController::class, 'blogs'])->name('blogs');
    Route::get('/blog/{slug}', [ArticleController::class, 'show'])->name('blog.show');

    /* ------------------------ Marketing pages --------------------------- */
    // NOTE: `/about` and `/appointments/guide` used to share one path, so the
    // second declaration silently overwrote the first route name and every
    // `route('about')` call failed. They now have distinct paths.
    Route::get('/emergency', [PageController::class, 'emergency'])->name('emergency');
    Route::get('/about', [PageController::class, 'about'])->name('about');
    // /blood/home-collections is served by HomeCollectionController through
    // Routes/home-collection.php, which also stores the request. The old
    // PageController action here would shadow it, so it is removed.
    /* ------------------- §8 footer-linked content pages ---------------- */
    // These were specified in §8 of the content document but had no route,
    // so every footer link in this group was dead. Copy lives in
    // `page_sections` under contact.* / bedcharges.* / services.*.
    Route::get('/services', [SitePageController::class, 'services'])->name('services');
    Route::get('/contact', [SitePageController::class, 'contact'])->name('contact');
    Route::get('/bed-charges', [SitePageController::class, 'bedCharges'])->name('bed-charges');
    // §8.2–§8.10 service pages — one view, copy keyed `service.{key}.hero`.
    Route::get('/services/{service}', [SitePageController::class, 'service'])
        ->whereIn('service', ['diagnostics', 'home-sample-collection', 'online-report', 'blood-bank', 'dialysis', 'cath-lab', 'operation-theatres', 'pharmacy', 'ambulance'])
        ->name('service-page');    Route::get('/appointments/guide', [PageController::class, 'appointmentsGuide'])
        ->name('appointments.guide');

    /* --------------------- Centres of Excellence ------------------------ */
    // Their own pages. `/centres` was never a real route before, so every
    // seeded centre linking to it produced a 404; these are the endpoints
    // the seeds and the department pages now point at.
    Route::get('/centers-of-excellence', [FrontCentreController::class, 'index'])
        ->name('centres.index');
    Route::get('/centers-of-excellence/{slug}', [FrontCentreController::class, 'show'])
        ->name('centres.show');

    /* -------------------------- Critical care --------------------------- */
    Route::get('/critical-care', [CriticalCareController::class, 'index'])
        ->name('critical-care');
    Route::get('/critical-care/{slug}/teams/{team}', [CriticalCareController::class, 'team'])
        ->where(['slug' => '[a-z0-9-]+', 'team' => '[a-z0-9-]+'])
        ->name('critical-care.team');
    Route::get('/critical-care/{slug}', [CriticalCareController::class, 'show'])
        ->where('slug', '[a-z0-9-]+')
        ->name('critical-care.show');
    // Short aliases so every care unit is reachable at the same depth.
    Route::permanentRedirect('/icu', '/critical-care/icu');
    Route::permanentRedirect('/ccu', '/critical-care/ccu');
    Route::permanentRedirect('/hdu', '/critical-care/hdu');
    Route::permanentRedirect('/nicu', '/critical-care/nicu');
    Route::permanentRedirect('/surgial-hdu', '/critical-care/surgial-hdu');
    Route::permanentRedirect('/critical-care/nsu', '/critical-care/nicu');
});

/*
|--------------------------------------------------------------------------
| FRONTEND module — administration
|--------------------------------------------------------------------------
|
| Prefix: /admin/centres   Name: centre.*
| Centres are managed on their own screen rather than from the department
| pages, because they are a separate content type with their own pages.
| The list is gated on `centre.view` the same way articles are — this
| screen used to run on `auth` alone, which let any signed-in user
| create, edit and delete a centre.
|
*/
Route::prefix('admin/centres')
    ->name('centre.')
    ->middleware(['web', 'auth', 'verified'])
    ->group(function (): void {
        Route::get('/', [CentreController::class, 'index'])
            ->middleware('permission:centre.view')
            ->name('index');
        Route::get('/{centre}/edit', [CentreController::class, 'edit'])
            ->middleware('permission:centre.update')
            ->name('edit');
        Route::post('/', [CentreController::class, 'store'])
            ->middleware('permission:centre.create')
            ->name('store');
        Route::put('/{centre}', [CentreController::class, 'update'])
            ->middleware('permission:centre.update')
            ->name('update');
        Route::delete('/{centre}', [CentreController::class, 'destroy'])
            ->middleware('permission:centre.delete')
            ->name('destroy');
    });

/*
|--------------------------------------------------------------------------
| FRONTEND module — news and blog administration
|--------------------------------------------------------------------------
|
| Prefix: /admin/articles   Name: article.*
| Both kinds share the articles table, so one screen maintains news and
| blog together and filters on `kind`.
|
*/
Route::prefix('admin/articles')
    ->name('article.')
    ->middleware(['web', 'auth', 'verified'])
    ->group(function (): void {
        Route::get('/', [AdminArticleController::class, 'index'])
            ->middleware('permission:article.view')
            ->name('index');
        Route::get('/create', [AdminArticleController::class, 'create'])
            ->middleware('permission:article.create')
            ->name('create');
        Route::post('/', [AdminArticleController::class, 'store'])
            ->middleware('permission:article.create')
            ->name('store');
        Route::get('/{article}/edit', [AdminArticleController::class, 'edit'])
            ->middleware('permission:article.update')
            ->name('edit');
        Route::put('/{article}', [AdminArticleController::class, 'update'])
            ->middleware('permission:article.update')
            ->name('update');
        Route::delete('/{article}', [AdminArticleController::class, 'destroy'])
            ->middleware('permission:article.delete')
            ->name('destroy');
    });

Route::prefix('admin/health-packages')
    ->name('health-package.')
    ->middleware(['web', 'auth', 'verified'])
    ->group(function (): void {
        Route::get('/', [AdminHealthPackageController::class, 'index'])
            ->middleware('permission:health-package.view')
            ->name('index');
        Route::post('/', [AdminHealthPackageController::class, 'store'])
            ->middleware('permission:health-package.create')
            ->name('store');
        Route::put('/{package}', [AdminHealthPackageController::class, 'update'])
            ->middleware('permission:health-package.update')
            ->name('update');
        Route::delete('/{package}', [AdminHealthPackageController::class, 'destroy'])
            ->middleware('permission:health-package.delete')
            ->name('destroy');
    });

Route::prefix('admin/menu')
    ->name('menu.')
    ->middleware(['web', 'auth', 'verified'])
    ->group(function (): void {
        Route::get('/', [AdminNavItemController::class, 'index'])
            ->middleware('permission:menu.view')
            ->name('index');
        Route::post('/', [AdminNavItemController::class, 'store'])
            ->middleware('permission:menu.create')
            ->name('store');
        Route::put('/{item}', [AdminNavItemController::class, 'update'])
            ->middleware('permission:menu.update')
            ->name('update');
        Route::delete('/{item}', [AdminNavItemController::class, 'destroy'])
            ->middleware('permission:menu.delete')
            ->name('destroy');
    });

Route::prefix('admin/emergency')
    ->name('emergency.')
    ->middleware(['web', 'auth', 'verified'])
    ->group(function (): void {
        Route::get('/', [AdminEmergencyServiceController::class, 'index'])
            ->middleware('permission:emergency.view')
            ->name('index');
        Route::post('/', [AdminEmergencyServiceController::class, 'store'])
            ->middleware('permission:emergency.create')
            ->name('store');
        Route::put('/{emergencyService}', [AdminEmergencyServiceController::class, 'update'])
            ->middleware('permission:emergency.update')
            ->name('update');
        Route::delete('/{emergencyService}', [AdminEmergencyServiceController::class, 'destroy'])
            ->middleware('permission:emergency.delete')
            ->name('destroy');
    });

Route::prefix('admin/stats')
    ->name('stat.')
    ->middleware(['web', 'auth', 'verified'])
    ->group(function (): void {
        Route::get('/', [AdminSiteStatController::class, 'index'])
            ->middleware('permission:stat.view')
            ->name('index');
        Route::post('/', [AdminSiteStatController::class, 'store'])
            ->middleware('permission:stat.create')
            ->name('store');
        Route::put('/{siteStat}', [AdminSiteStatController::class, 'update'])
            ->middleware('permission:stat.update')
            ->name('update');
        Route::delete('/{siteStat}', [AdminSiteStatController::class, 'destroy'])
            ->middleware('permission:stat.delete')
            ->name('destroy');
    });

Route::prefix('admin/partners')
    ->name('partner.')
    ->middleware(['web', 'auth', 'verified'])
    ->group(function (): void {
        Route::get('/', [AdminPartnerController::class, 'index'])
            ->middleware('permission:partner.view')
            ->name('index');
        Route::post('/', [AdminPartnerController::class, 'store'])
            ->middleware('permission:partner.create')
            ->name('store');
        Route::put('/{partner}', [AdminPartnerController::class, 'update'])
            ->middleware('permission:partner.update')
            ->name('update');
        Route::delete('/{partner}', [AdminPartnerController::class, 'destroy'])
            ->middleware('permission:partner.delete')
            ->name('destroy');
    });

Route::prefix('admin/testimonials')
    ->name('testimonial.')
    ->middleware(['web', 'auth', 'verified'])
    ->group(function (): void {
        Route::get('/', [AdminTestimonialController::class, 'index'])
            ->middleware('permission:testimonial.view')
            ->name('index');
        Route::post('/', [AdminTestimonialController::class, 'store'])
            ->middleware('permission:testimonial.create')
            ->name('store');
        Route::put('/{testimonial}', [AdminTestimonialController::class, 'update'])
            ->middleware('permission:testimonial.update')
            ->name('update');
        Route::delete('/{testimonial}', [AdminTestimonialController::class, 'destroy'])
            ->middleware('permission:testimonial.delete')
            ->name('destroy');
    });

/*
|--------------------------------------------------------------------------
| FRONTEND module — page copy (About / Centres / Critical Care chrome)
|--------------------------------------------------------------------------
*/
Route::prefix('admin/pages')
    ->name('page-copy.')
    ->middleware(['web', 'auth', 'verified'])
    ->group(function (): void {
        Route::get('/{page?}', [AdminPageCopyController::class, 'edit'])
            ->middleware('permission:page-section.view')
            ->where('page', 'about|centres|centres_single|critical|critical_single|emergency')
            ->name('edit');
        Route::put('/{page}', [AdminPageCopyController::class, 'update'])
            ->middleware('permission:page-section.update')
            ->where('page', 'about|centres|centres_single|critical|critical_single|emergency')
            ->name('update');
    });

/*
|--------------------------------------------------------------------------
| FRONTEND module — critical care content
|--------------------------------------------------------------------------
*/
Route::prefix('admin/critical-care')
    ->name('critical-care.admin.')
    ->middleware(['web', 'auth', 'verified'])
    ->group(function (): void {
        Route::get('/', [AdminCriticalCareController::class, 'index'])
            ->middleware('permission:critical-care.view')
            ->name('index');
        Route::get('/page', [AdminCriticalCareController::class, 'editPage'])
            ->middleware('permission:critical-care.update')
            ->name('page.edit');
        Route::put('/page', [AdminCriticalCareController::class, 'updatePage'])
            ->middleware('permission:critical-care.update')
            ->name('page.update');
        Route::get('/create', [AdminCriticalCareController::class, 'create'])
            ->middleware('permission:critical-care.create')
            ->name('create');
        Route::post('/', [AdminCriticalCareController::class, 'store'])
            ->middleware('permission:critical-care.create')
            ->name('store');
        Route::get('/{unit}/teams', [AdminCareTeamController::class, 'index'])
            ->middleware('permission:critical-care.view')
            ->name('teams.index');
        Route::post('/{unit}/teams', [AdminCareTeamController::class, 'store'])
            ->middleware('permission:critical-care.create')
            ->name('teams.store');
        Route::put('/{unit}/teams/{team}', [AdminCareTeamController::class, 'update'])
            ->middleware('permission:critical-care.update')
            ->name('teams.update');
        Route::delete('/{unit}/teams/{team}', [AdminCareTeamController::class, 'destroy'])
            ->middleware('permission:critical-care.delete')
            ->name('teams.destroy');
        Route::get('/{unit}/teams/{team}/members', [AdminCareTeamMemberController::class, 'index'])
            ->middleware('permission:critical-care.view')
            ->name('teams.members.index');
        Route::post('/{unit}/teams/{team}/members', [AdminCareTeamMemberController::class, 'store'])
            ->middleware('permission:critical-care.create')
            ->name('teams.members.store');
        Route::put('/{unit}/teams/{team}/members/{member}', [AdminCareTeamMemberController::class, 'update'])
            ->middleware('permission:critical-care.update')
            ->name('teams.members.update');
        Route::delete('/{unit}/teams/{team}/members/{member}', [AdminCareTeamMemberController::class, 'destroy'])
            ->middleware('permission:critical-care.delete')
            ->name('teams.members.destroy');
        Route::get('/{unit}/edit', [AdminCriticalCareController::class, 'edit'])
            ->middleware('permission:critical-care.update')
            ->name('edit');
        Route::put('/{unit}', [AdminCriticalCareController::class, 'update'])
            ->middleware('permission:critical-care.update')
            ->name('update');
        Route::delete('/{unit}', [AdminCriticalCareController::class, 'destroy'])
            ->middleware('permission:critical-care.delete')
            ->name('destroy');
    });
