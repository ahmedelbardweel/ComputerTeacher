<?php

use App\Http\Controllers\AcademicController;
use App\Http\Controllers\AccessController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AlertController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\DocumentTemplateController;
use App\Http\Controllers\GatewaySettingController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\CategoryOrderController;
use App\Http\Controllers\PublicLibraryController;
use App\Http\Controllers\LicenseCourseController;
use App\Http\Controllers\MarketingController;
use App\Http\Controllers\MessageSettingController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\PlatformController;
use App\Http\Controllers\QuestionBankController;
use App\Http\Controllers\RefundController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SecurityController;
use App\Http\Controllers\SupportController;
use App\Http\Controllers\TeacherAccessController;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\TeacherDocumentController;
use App\Http\Controllers\TeacherLibraryController;
use App\Http\Controllers\TeacherNotificationController;
use App\Http\Controllers\TeacherServiceController;
use App\Http\Controllers\TestimonialController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VisitorController;
use App\Http\Middleware\CheckTeacherService;
use App\Http\Middleware\EnsureActive;
use App\Services\DocumentCatalog;
use App\Services\DocumentTemplates;
use App\Services\SiteOptions;
use App\Services\TeacherNotifications;
use App\Services\TeacherServices;
use Illuminate\Support\Facades\Route;

Route::view('/design-system', 'design-system')->name('design-system');
Route::post('/payments/{gateway}/callback/{invoice:number}', [PaymentController::class, 'callback'])
    ->whereIn('gateway', ['tap', 'moyasar'])
    ->middleware('throttle:60,1,billing.callback')->name('billing.callback');
Route::middleware(EnsureActive::class)->group(function (): void {
    Route::get('/', [VisitorController::class, 'home'])->name('home');
    Route::get('/sitemap.xml', [VisitorController::class, 'sitemap'])->name('sitemap');
    Route::get('/site-logo', [PlatformController::class, 'logo'])->name('site.logo');
    Route::get('/library', [PublicLibraryController::class, 'index'])->name('public.library');
    Route::get('/library/{file}/download', [PublicLibraryController::class, 'download'])->whereNumber('file')->middleware('throttle:30,1,library.public')->name('public.download');
    Route::get('/free-worksheet', [VisitorController::class, 'worksheet'])->name('visitor.worksheet');
    Route::get('/news/{post}', [VisitorController::class, 'news'])->whereNumber('post')->name('visitor.news');
    Route::get('/news/{post}/cover', [NewsController::class, 'cover'])->whereNumber('post')->name('news.cover');
    Route::get('/samples/{id}', [VisitorController::class, 'sample'])->whereNumber('id')->middleware('throttle:30,1')->name('visitor.sample');
    Route::get('/policies/{page}', [VisitorController::class, 'policy'])->whereIn('page', array_keys(SiteOptions::POLICIES))->name('visitor.policy');
    Route::post('/contact', [VisitorController::class, 'contact'])->middleware('throttle:4,10,visitor.contact')->name('visitor.contact');
    Route::middleware('guest')->group(function (): void {
        Route::get('/login', [AccessController::class, 'home'])->name('login');
        Route::post('/login', [AccessController::class, 'login'])->name('login.submit');
        Route::get('/forgot-password', [PasswordResetController::class, 'requestForm'])->name('password.request');
        Route::post('/forgot-password', [PasswordResetController::class, 'send'])->middleware('throttle:5,1,password.email')->name('password.email');
        Route::get('/reset-password/{token}', [PasswordResetController::class, 'form'])->name('password.reset');
        Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:6,1,password.reset')->name('password.update');
        Route::get('/register', [AccessController::class, 'registration'])->name('register');
        Route::post('/register', [AccessController::class, 'register'])
            ->middleware('throttle:5,1,teacher-registration')->name('register.store');
        Route::get('/setup', [AccessController::class, 'setup'])->name('setup');
        Route::post('/setup', [AccessController::class, 'createOwner'])->middleware('throttle:5,1')->name('setup.store');
    });
    Route::middleware(['auth', 'auth.session'])->group(function (): void {
        Route::prefix('teacher/services')->middleware(['can:teacher', CheckTeacherService::class])->name('tools.')->group(function (): void {
            Route::get('/', [TeacherDocumentController::class, 'home'])->name('home');
            Route::controller(QuestionBankController::class)->group(function (): void {
                Route::get('/questions', 'index')->name('questions');
                Route::get('/questions/{question}/edit', 'index')->whereNumber('question')->name('questions.edit');
                Route::post('/questions', 'save')->name('questions.store');
                Route::put('/questions/{question}', 'save')->whereNumber('question')->name('questions.update');
                Route::delete('/questions/{question}', 'destroy')->whereNumber('question')->name('questions.delete');
            });
            Route::prefix('license')->name('license.')->controller(LicenseCourseController::class)->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::get('/{lesson}', 'index')->whereNumber('lesson')->name('show');
                Route::get('/{lesson}/download', 'download')->whereNumber('lesson')->name('download');
                Route::post('/{lesson}/complete', 'complete')->whereNumber('lesson')->name('complete');
            });
            Route::prefix('{kind}')->where(['kind' => implode('|', array_keys(DocumentCatalog::TYPES)), 'document' => '[0-9]+'])
                ->controller(TeacherDocumentController::class)->group(function (): void {
                    Route::get('/', 'index')->name('list');
                    Route::get('/create', 'form')->name('create');
                    Route::post('/', 'save')->name('store');
                    Route::get('/{document}', 'show')->name('show');
                    Route::get('/{document}/edit', 'form')->name('edit');
                    Route::put('/{document}', 'save')->name('update');
                    Route::delete('/{document}', 'destroy')->name('delete');
                    Route::get('/{document}/pdf', 'show')->middleware('throttle:10,1,document.pdf')->name('pdf');
                    Route::get('/{document}/evidence/{attachment}', 'download')->whereNumber('attachment')->name('evidence');
                });
        });
        Route::prefix('admin/license')->middleware('can:manage-content')->name('license.')->controller(LicenseCourseController::class)->group(function (): void {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'form')->name('create');
            Route::post('/', 'save')->name('store');
            Route::get('/{lesson}', 'index')->whereNumber('lesson')->name('show');
            Route::get('/{lesson}/download', 'download')->whereNumber('lesson')->name('download');
            Route::get('/{lesson}/edit', 'form')->whereNumber('lesson')->name('edit');
            Route::put('/{lesson}', 'save')->whereNumber('lesson')->name('update');
        });
        foreach (['teacher', 'admin'] as $role) {
            Route::prefix($role.'/support')->middleware($role === 'admin' ? 'can:support' : 'can:teacher')->name($role.'.support.')
                ->controller(SupportController::class)->group(function (): void {
                    Route::get('/', 'index')->name('index');
                    Route::get('/create', 'create')->name('create');
                    Route::post('/', 'store')->middleware('throttle:5,1,support.open')->name('store');
                    Route::put('/read-all', 'readAll')->name('read-all');
                    Route::get('/{ticket}', 'show')->whereNumber('ticket')->name('show');
                    Route::post('/{ticket}/reply', 'reply')->whereNumber('ticket')->middleware('throttle:15,1,support.reply')->name('reply');
                    Route::put('/{ticket}/{action}', 'status')->whereNumber('ticket')->whereIn('action', ['close', 'reopen'])->middleware('throttle:10,1,support.status')->name('status');
                    Route::get('/{ticket}/attachments/{attachment}', 'download')->whereNumber(['ticket', 'attachment'])->name('download');
                });
        }
        Route::post('/invoices/{invoice}/email', [AlertController::class, 'send'])->middleware('throttle:3,5,receipt')->name('billing.email');
        Route::get('/invoices/{invoice}', [BillingController::class, 'show'])->name('billing.show');
        Route::post('/invoices/{invoice}/verify', [PaymentController::class, 'verify'])->middleware('throttle:12,1,billing.verify')->name('billing.verify');
        Route::prefix('teacher')->middleware('can:teacher')->group(function (): void {
            Route::get('/plans', [PlanController::class, 'index'])->name('teacher.plans');
            Route::post('/plans/{plan}/order', [BillingController::class, 'order'])->middleware('throttle:10,1,teacher.order')->name('teacher.order');
            Route::post('/invoices/{invoice}/extend', [BillingController::class, 'extend'])->middleware('throttle:10,1,extend')->name('teacher.extend');
            Route::post('/invoices/{invoice}/refund', [RefundController::class, 'store'])->middleware('throttle:5,1,refund')->name('teacher.refund');
            Route::get('/subscriptions', [BillingController::class, 'index'])->name('teacher.billing');
            Route::post('/invoices/{invoice}/pay', [PaymentController::class, 'pay'])->middleware('throttle:6,1,billing.pay')->name('billing.pay');
            Route::post('/invoices/{invoice}/cancel', [BillingController::class, 'cancel'])->name('billing.cancel');
            Route::get('/invoices/{invoice}/return', [PaymentController::class, 'verify'])->middleware('throttle:12,1,billing.return')->name('billing.return');
        });
        Route::post('/logout', [AccessController::class, 'logout'])->name('logout');
        Route::get('/account', [AccountController::class, 'index'])->name('account');
        Route::put('/account/profile', [AccountController::class, 'update'])->middleware('throttle:10,1,profile')->name('account.update');
        Route::post('/email/verification-notification', [AccountController::class, 'sendEmail'])->middleware('throttle:1,1,verify.email')->name('verification.send');
        Route::get('/email/verify/{id}/{hash}', [AccountController::class, 'verifyEmail'])->middleware(['signed:relative', 'throttle:8,1,verify.link'])->name('verification.verify');
        Route::post('/account/phone/send', [AccountController::class, 'sendPhone'])->middleware(['throttle:1,1,phone.send', 'throttle:5,60,phone.hour'])->name('phone.send');
        Route::post('/account/phone/verify', [AccountController::class, 'verifyPhone'])->middleware('throttle:6,1,phone.verify')->name('phone.verify');
        Route::get('/account/devices', [SecurityController::class, 'index'])->name('security.index');
        Route::delete('/account/devices/others', [SecurityController::class, 'others'])->name('security.others');
        Route::delete('/account/devices/{device}', [SecurityController::class, 'remove'])->whereNumber('device')->name('security.remove');
        Route::put('/account', [AccessController::class, 'password'])->middleware('throttle:6,1')->name('password.change');
        Route::prefix('teacher')->middleware('can:teacher')->controller(TeacherController::class)->group(function (): void {
            Route::get('/', 'dashboard')->name('teacher');
            Route::get('/courses', 'courses')->name('teacher.courses');
            Route::get('/courses/{course}/categories/order', [CategoryOrderController::class, 'index'])->whereNumber('course')->name('teacher.categories.order');
            Route::put('/courses/{course}/categories/order', [CategoryOrderController::class, 'save'])->whereNumber('course')->name('teacher.categories.save');
            Route::delete('/courses/{course}/categories/order', [CategoryOrderController::class, 'reset'])->whereNumber('course')->name('teacher.categories.reset');
            Route::get('/courses/{course}/categories/{category}', 'show')->whereNumber(['course', 'category'])->name('teacher.course.category');
            Route::get('/courses/{course}', 'show')->whereNumber('course')->name('teacher.course');
            Route::get('/courses/{course}/files/{file}/download', 'download')->whereNumber(['course', 'file'])->name('teacher.download');
            Route::get('/courses/{course}/files/{file}/preview', 'preview')->whereNumber(['course', 'file'])->name('teacher.preview');
            Route::get('/courses/{course}/files/{file}/inline', 'inline')->whereNumber(['course', 'file'])->name('teacher.inline');
        });
        Route::prefix('teacher/news')->middleware('can:teacher')->name('teacher.news.')->controller(NewsController::class)->group(function (): void {
            Route::get('/', 'teacherIndex')->name('index');
            Route::get('/{post}', 'teacherShow')->whereNumber('post')->name('show');
        });
        Route::prefix('teacher/reviews')->middleware('can:teacher')->name('teacher.reviews.')->controller(TestimonialController::class)->group(function (): void {
            Route::get('/', 'teacherIndex')->name('index');
            Route::post('/', 'submit')->middleware('throttle:5,10,teacher.review')->name('store');
        });
        Route::prefix('teacher')->middleware('can:teacher')->name('teacher.')->controller(TeacherLibraryController::class)->group(function (): void {
            Route::get('/search', 'search')->name('search');
            Route::get('/favorites', 'collection')->name('favorites');
            Route::match(['put', 'delete'], '/favorites/{file}', 'favorite')->whereNumber('file')->name('favorite');
            Route::match(['put', 'delete'], '/favorites/categories/{category}', 'favoriteCategory')->whereNumber('category')->name('favorite-category');
            Route::get('/downloads', 'collection')->name('downloads');
            Route::delete('/downloads', 'clear')->name('downloads.clear');
            Route::get('/history', 'history')->name('history');
            Route::delete('/history', 'clear')->name('history.clear');
            Route::get('/courses/order', 'order')->name('courses.order');
            Route::put('/courses/order', 'saveOrder')->name('courses.save-order');
            Route::delete('/courses/order', 'resetOrder')->name('courses.reset-order');
        });
        Route::prefix('teacher/notifications')->middleware('can:teacher')->controller(TeacherNotificationController::class)->group(function (): void {
            Route::get('/', 'index')->name('teacher.notifications');
            Route::put('/read-all', 'readAll')->name('teacher.notifications.all');
            Route::put('/{kind}/{item}', 'read')->whereNumber('item')->whereIn('kind', array_keys(TeacherNotifications::LABELS))->name('teacher.notifications.read');
        });
        Route::prefix('admin')->middleware('can:admin')->group(function (): void {
            Route::get('/preview', [VisitorController::class, 'home'])->middleware('can:manage-settings')->name('visitor.preview');
            Route::middleware('can:manage-settings')->group(function (): void {
                Route::get('/settings', [PlatformController::class, 'settings'])->name('site.settings');
                Route::put('/settings', [PlatformController::class, 'save'])->name('site.save');
                Route::put('/settings/landing', [PlatformController::class, 'landing'])->name('site.landing');
                Route::put('/maintenance', [PlatformController::class, 'maintenance'])->name('site.maintenance');
                Route::put('/policies/{page}', [PlatformController::class, 'policy'])->whereIn('page', array_keys(SiteOptions::POLICIES))->name('site.policy');
            });
            Route::middleware('can:owner')->group(function (): void {
                Route::put('/roles/{user}', [PlatformController::class, 'permissions'])->name('roles.save');
                Route::post('/expenses', [ReportController::class, 'expense'])->name('expenses.store');
                Route::delete('/expenses/{expense}', [ReportController::class, 'remove'])->whereNumber('expense')->name('expenses.remove');
                Route::get('/backups', [BackupController::class, 'index'])->name('backups.index');
                Route::post('/backups', [BackupController::class, 'store'])->middleware('throttle:5,10,backup.create')->name('backups.store');
                Route::post('/backups/{backup}/restore', [BackupController::class, 'restore'])->whereUuid('backup')->middleware('throttle:3,15,backup.restore')->name('backups.restore');
            });
            Route::get('/announcements', [PlatformController::class, 'announcements'])->middleware('can:announce')->name('announcements.index');
            Route::post('/announcements', [PlatformController::class, 'send'])->middleware(['can:announce', 'throttle:10,10'])->name('announcements.send');
            Route::put('/announcements/notice', [PlatformController::class, 'notice'])->middleware('can:announce')->name('announcements.notice');
            Route::get('/inbox', [PlatformController::class, 'inbox'])->middleware('can:support')->name('inbox.index');
            Route::put('/inbox/{message}', [PlatformController::class, 'handled'])->middleware('can:support')->whereNumber('message')->name('inbox.handled');
            Route::get('/reports/excel', ReportController::class)->middleware('can:view-finance')->name('reports.excel');
            Route::prefix('document-templates')->name('templates.')->middleware('can:manage-content')
                ->where(['kind' => implode('|', DocumentTemplates::KINDS), 'template' => '[0-9]+'])
                ->controller(DocumentTemplateController::class)->group(function (): void {
                    Route::get('/', 'index')->name('index');
                    Route::get('/{kind}/create', 'form')->name('create');
                    Route::post('/{kind}', 'save')->name('store');
                    Route::get('/{kind}/{template}/edit', 'form')->name('edit');
                    Route::put('/{kind}/{template}', 'save')->name('update');
                    Route::patch('/{kind}/{template}', 'toggle')->name('toggle');
                });
            Route::controller(TeacherServiceController::class)->middleware('can:manage-services')->name('services.')->group(function (): void {
                Route::get('/teacher-services', 'index')->name('index');
                Route::put('/teacher-services/{service}', 'update')->whereIn('service', array_keys(TeacherServices::CATALOG))->name('update');
                Route::patch('/teacher-services/{service}', 'update')->whereIn('service', array_keys(TeacherServices::CATALOG))->name('toggle');
                Route::get('/subscriptions/{subscription}/services', 'subscription')->middleware('can:view-finance')->name('subscription');
                Route::put('/subscriptions/{subscription}/services', 'saveSubscription')->middleware('can:view-finance')->name('subscription.update');
            });
            Route::middleware('can:manage-messages')->group(function (): void {
                Route::get('/messages', [MessageSettingController::class, 'index'])->name('messages.index');
                Route::put('/messages/{service}', [MessageSettingController::class, 'update'])
                    ->whereIn('service', ['brevo', 'taqnyat'])->name('messages.update');
                Route::post('/messages/{service}/test', [MessageSettingController::class, 'test'])
                    ->whereIn('service', ['brevo', 'taqnyat'])->middleware('throttle:5,1,messages.test')->name('messages.test');
            });
            Route::get('/refunds', [RefundController::class, 'index'])->middleware('can:view-finance')->name('refunds.index');
            Route::get('/plans', [PlanController::class, 'index'])->middleware('can:view-finance')->name('plans.index');
            Route::get('/billing', [BillingController::class, 'index'])->middleware('can:view-finance')->name('billing.index');
            Route::get('/reports', ReportController::class)->middleware('can:view-finance')->name('reports.index');
            Route::middleware('can:manage-gateways')->group(function (): void {
                Route::get('/payment-gateways', [GatewaySettingController::class, 'index'])->name('gateways.index');
                Route::post('/payment-gateways/{gateway}/test', [GatewaySettingController::class, 'checkConnection'])
                    ->whereIn('gateway', ['tap', 'moyasar'])->middleware('throttle:10,1,gateways.test')->name('gateways.test');
                Route::put('/payment-gateways/{gateway}', [GatewaySettingController::class, 'update'])
                    ->whereIn('gateway', ['tap', 'moyasar'])->name('gateways.update');
            });
            Route::middleware('can:manage-billing')->group(function (): void {
                Route::get('/marketing', [MarketingController::class, 'index'])->name('marketing.index');
                Route::post('/promotions', [MarketingController::class, 'store'])->name('marketing.store');
                Route::put('/promotions/{promotion}', [MarketingController::class, 'toggle'])->name('marketing.toggle');
                Route::put('/addon-prices', [MarketingController::class, 'price'])->name('marketing.price');
                Route::put('/tax-settings', [MarketingController::class, 'tax'])->name('marketing.tax');
                Route::put('/refunds/{refund}', [RefundController::class, 'review'])->name('refunds.review');
                Route::get('/invoice-mail', [AlertController::class, 'index'])->name('invoice-mail.index');
                Route::put('/invoice-mail', [AlertController::class, 'update'])->name('invoice-mail.update');
                Route::get('/plans/create', [PlanController::class, 'form'])->name('plans.create');
                Route::post('/plans', [PlanController::class, 'save'])->name('plans.store');
                Route::get('/plans/{plan}/edit', [PlanController::class, 'form'])->name('plans.edit');
                Route::put('/plans/{plan}', [PlanController::class, 'save'])->name('plans.update');
                Route::put('/subscriptions/{subscription}', [BillingController::class, 'toggle'])->name('subscriptions.toggle');
                Route::put('/subscriptions/{subscription}/device-limit', [SecurityController::class, 'limit'])->name('subscriptions.limit');
            });
            Route::get('/', [AdminController::class, 'index'])->name('admin');
            Route::prefix('library')->middleware('can:manage-content')->controller(LibraryController::class)->group(function (): void {
                Route::get('/', 'courses')->name('library');
                Route::post('/{course}/categories/presets', 'presets')->name('library.presets');
                Route::get('/{course}/files/{record}/download', 'download')->whereNumber('record')->name('library.download');
                Route::prefix('{course}/{section}')->name('library.')->group(function (): void {
                    Route::get('/', 'index')->name('index');
                    Route::get('/create', 'create')->name('create');
                    Route::post('/', 'save')->name('store');
                    Route::get('/{record}/edit', 'edit')->whereNumber('record')->name('edit');
                    Route::put('/{record}', 'save')->whereNumber('record')->name('update');
                    Route::delete('/{record}', 'destroy')->whereNumber('record')->name('destroy');
                });
            });
            Route::redirect('/academics', '/admin/academics/years')->middleware('can:manage-content')->name('academics');
            Route::prefix('academics/{section}')->name('academics.')->middleware('can:manage-content')
                ->controller(AcademicController::class)->group(function (): void {
                    Route::get('/', 'index')->name('index');
                    Route::get('/create', 'create')->name('create');
                    Route::post('/', 'save')->name('store');
                    Route::get('/{record}/edit', 'edit')->whereNumber('record')->name('edit');
                    Route::put('/{record}', 'save')->whereNumber('record')->name('update');
                    Route::delete('/{record}', 'destroy')->whereNumber('record')->name('destroy');
                });
            Route::prefix('news')->name('news.')->middleware('can:manage-content')->controller(NewsController::class)->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::get('/create', 'create')->name('create');
                Route::post('/', 'save')->name('store');
                Route::get('/categories', 'categories')->name('categories');
                Route::post('/categories', 'saveCategory')->name('categories.store');
                Route::put('/categories/{category}', 'saveCategory')->whereNumber('category')->name('categories.update');
                Route::delete('/categories/{category}', 'destroyCategory')->whereNumber('category')->name('categories.destroy');
                Route::get('/{post}/edit', 'edit')->whereNumber('post')->name('edit');
                Route::put('/{post}', 'save')->whereNumber('post')->name('update');
                Route::delete('/{post}', 'destroy')->whereNumber('post')->name('destroy');
            });
            Route::prefix('reviews')->name('reviews.')->middleware('can:manage-content')->controller(TestimonialController::class)->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'save')->name('store');
                Route::put('/{testimonial}', 'save')->whereNumber('testimonial')->name('update');
                Route::put('/{testimonial}/toggle', 'toggle')->whereNumber('testimonial')->name('toggle');
                Route::delete('/{testimonial}', 'destroy')->whereNumber('testimonial')->name('destroy');
            });
            Route::get('/roles', [PlatformController::class, 'roles'])->name('roles');
            Route::get('/activity', [AdminController::class, 'activity'])->middleware('can:audit')->name('activity');
            Route::get('/users', [UserController::class, 'index'])->middleware('can:view-users')->name('users.index');
            Route::middleware('can:manage-users')->group(function (): void {
                Route::get('/users/{user}/devices', [SecurityController::class, 'index'])->name('users.devices');
                Route::delete('/users/{user}/devices/{device}', [SecurityController::class, 'removeFor'])->whereNumber('device')->name('users.devices.remove');
                Route::get('/users/{user}/courses', [TeacherAccessController::class, 'index'])->name('users.courses');
                Route::match(['post', 'delete'], '/users/{user}/courses/{offering}', [TeacherAccessController::class, 'update'])->name('users.access');
                Route::resource('users', UserController::class)->only(['create', 'store', 'edit', 'update', 'destroy']);
            });
        });
    });
});
