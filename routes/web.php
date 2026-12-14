<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminAgencyController;
use App\Http\Controllers\AdminAuditLogController;
use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AdminBookingController;
use App\Http\Controllers\AdminCouponController;
use App\Http\Controllers\AdminExperienceController;
use App\Http\Controllers\AdminHotelController;
use App\Http\Controllers\AdminHomeContentController;
use App\Http\Controllers\AdminNotificationController;
use App\Http\Controllers\AdminPageHeroController;
use App\Http\Controllers\AdminPackageController;
use App\Http\Controllers\AdminReviewController;
use App\Http\Controllers\AdminPaymentController;
use App\Http\Controllers\AdminStoryController;
use App\Http\Controllers\AdminTransportController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AgencyAuthController;
use App\Http\Controllers\AgencyAvailabilityController;
use App\Http\Controllers\AgencyDashboardController;
use App\Http\Controllers\AgencyPackageController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Auth\SocialiteController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SuperAdminAuthController;
use App\Http\Controllers\SuperAdminDashboardController;
use App\Http\Controllers\SuperAdminPasswordController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/destinations', [PageController::class, 'destinations'])->name('destinations');
Route::get('/packages', [PageController::class, 'packages'])->name('packages');
Route::get('/experiences', [PageController::class, 'experiences'])->name('experiences');
Route::get('/stories', [PageController::class, 'stories'])->name('stories');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::get('/health', HealthController::class)->name('health');

Route::prefix('agency')->group(function () {
    Route::get('/register', [AgencyAuthController::class, 'showRegister'])
        ->middleware('guest:agency')
        ->name('agency.register');
    Route::post('/register', [AgencyAuthController::class, 'register'])
        ->middleware('guest:agency')
        ->name('agency.register.submit');
    Route::get('/login', [AgencyAuthController::class, 'showLogin'])
        ->middleware('guest:agency')
        ->name('agency.login');
    Route::post('/login', [AgencyAuthController::class, 'login'])
        ->middleware('guest:agency')
        ->name('agency.login.submit');
    Route::post('/logout', [AgencyAuthController::class, 'logout'])
        ->middleware('auth:agency')
        ->name('agency.logout');

    Route::middleware(['auth:agency', 'agency.approved'])->group(function () {
        Route::get('/dashboard', [AgencyDashboardController::class, 'index'])->name('agency.dashboard');
        Route::get('/availability', [AgencyAvailabilityController::class, 'index'])->name('agency.availability');
        Route::post('/availability', [AgencyAvailabilityController::class, 'store'])->name('agency.availability.store');
        Route::delete('/availability/{availability}', [AgencyAvailabilityController::class, 'destroy'])->name('agency.availability.destroy');
        Route::get('/earnings', [AgencyDashboardController::class, 'earnings'])->name('agency.earnings');
        Route::get('/packages', [AgencyPackageController::class, 'index'])->name('agency.packages.index');
        Route::get('/packages/create', [AgencyPackageController::class, 'create'])->name('agency.packages.create');
        Route::post('/packages', [AgencyPackageController::class, 'store'])->name('agency.packages.store');
        Route::get('/packages/{package}/edit', [AgencyPackageController::class, 'edit'])->name('agency.packages.edit');
        Route::put('/packages/{package}', [AgencyPackageController::class, 'update'])->name('agency.packages.update');
        Route::delete('/packages/{package}', [AgencyPackageController::class, 'destroy'])->name('agency.packages.destroy');
        Route::put('/bookings/{booking}/status', [AgencyDashboardController::class, 'updateBookingStatus'])
            ->name('agency.bookings.status');
    });
});

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::get('/register', [RegistrationController::class, 'show'])->name('register');
Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:login')
    ->name('login.submit');
Route::post('/register', [RegistrationController::class, 'register'])->name('register.submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/auth/{provider}/redirect', [SocialiteController::class, 'redirect'])
    ->name('socialite.redirect');
Route::get('/auth/{provider}/callback', [SocialiteController::class, 'callback'])
    ->name('socialite.callback');

Route::middleware('auth')->group(function () {
    Route::get('/user', function () {
        return redirect()->route('user.bookings.index');
    })->name('user.dashboard');

    Route::post('/packages/{package}/reviews', [PageController::class, 'storeReview'])
        ->name('packages.reviews.store');
    Route::post('/bookings/from-package', [BookingController::class, 'storeFromPackage'])
        ->name('bookings.from-package');
    Route::put('/bookings/{booking}/coupon', [BookingController::class, 'updateCoupon'])
        ->name('bookings.coupon');
    Route::put('/bookings/{booking}/travellers', [BookingController::class, 'updateTravellers'])
        ->name('bookings.travellers');
    Route::put('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])
        ->name('bookings.cancel');
    Route::put('/bookings/{booking}/travel-date', [BookingController::class, 'updateTravelDate'])
        ->name('bookings.travel-date');

    // User bookings page - view all bookings
    Route::get('/bookings', function () {
        // Get all bookings for the authenticated user
        $bookings = \App\Models\Booking::where('user_id', auth()->id())
            ->with(['agency', 'payments', 'modifications'])
            ->latest()
            ->get();

        return view('user.bookings.index', compact('bookings'));
    })->name('user.bookings.index');

    // Payment routes - simple payment processing
    Route::get('/payment/checkout/{booking}', [PaymentController::class, 'checkout'])->name('payment.checkout');
    Route::post('/payment/process', [PaymentController::class, 'process'])->name('payment.process');
    Route::get('/payment/{payment}', [PaymentController::class, 'show'])->name('payment.show');
    Route::get('/payment/invoice/{payment}', [PaymentController::class, 'invoice'])
        ->name('payment.invoice');
    Route::post('/payment/initiate', [PaymentController::class, 'initiatePayment'])->name('payment.initiate');
});

Route::post('/payment/success', [PaymentController::class, 'success'])->name('payment.success');
Route::post('/payment/fail', [PaymentController::class, 'fail'])->name('payment.fail');
Route::post('/payment/cancel', [PaymentController::class, 'cancel'])->name('payment.cancel');
Route::post('/payment/ipn', [PaymentController::class, 'ipn'])->name('payment.ipn');

// Admin Auth
Route::get('/admin/login', [AdminAuthController::class, 'showLogin'])->name('admin.login');
Route::post('/admin/login', [AdminAuthController::class, 'login'])
    ->middleware('throttle:login');

// Dedicated Super Admin access.
Route::get('/super-admin/login', [SuperAdminAuthController::class, 'showLogin'])
    ->name('super-admin.login');
Route::post('/super-admin/login', [SuperAdminAuthController::class, 'login'])
    ->middleware('throttle:login')
    ->name('super-admin.login.submit');
Route::get('/super-admin/forgot-password', [SuperAdminPasswordController::class, 'requestForm'])
    ->name('super-admin.password.request');
Route::post('/super-admin/forgot-password', [SuperAdminPasswordController::class, 'sendResetLink'])
    ->middleware('throttle:5,1')
    ->name('super-admin.password.email');
Route::get('/super-admin/reset-password/{token}', [SuperAdminPasswordController::class, 'resetForm'])
    ->name('password.reset');
Route::post('/super-admin/reset-password', [SuperAdminPasswordController::class, 'reset'])
    ->middleware('throttle:5,1')
    ->name('super-admin.password.update');
Route::post('/super-admin/logout', [SuperAdminAuthController::class, 'logout'])
    ->middleware('auth')
    ->name('super-admin.logout');
Route::prefix('super-admin')->middleware(['auth', 'super.admin'])->group(function () {
    Route::get('/', function () {
        return redirect()->route('super-admin.dashboard');
    });
    Route::get('/dashboard', [SuperAdminDashboardController::class, 'index'])
        ->name('super-admin.dashboard');
});

// Admin Panel
Route::prefix('admin')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', function () {
        return redirect()->route('admin.dashboard');
    });
    Route::get('/dashboard', [AdminController::class, 'dashboard'])
        ->middleware('admin.permission:admin.dashboard.view')
        ->name('admin.dashboard');

    Route::middleware('admin.permission:admin.agencies.manage')->group(function () {
        Route::get('/agencies', [AdminAgencyController::class, 'index'])->name('admin.agencies');
        Route::get('/agencies/export', [AdminAgencyController::class, 'export'])->name('admin.agencies.export');
        Route::post('/agencies', [AdminAgencyController::class, 'store'])->name('admin.agencies.store');
        Route::put('/agencies/{agency}', [AdminAgencyController::class, 'update'])->name('admin.agencies.update');
        Route::put('/agencies/{agency}/approve', [AdminAgencyController::class, 'approve'])->name('admin.agencies.approve');
        Route::put('/agencies/{agency}/reject', [AdminAgencyController::class, 'reject'])->name('admin.agencies.reject');
        Route::get('/agencies/{agency}/document/view', [AdminAgencyController::class, 'viewDocument'])->name('admin.agencies.document.view');
        Route::get('/agencies/{agency}/document/download', [AdminAgencyController::class, 'downloadDocument'])->name('admin.agencies.document.download');
        Route::delete('/agencies/{agency}', [AdminAgencyController::class, 'destroy'])->name('admin.agencies.destroy');
    });

    Route::middleware('admin.permission:admin.users.manage')->group(function () {
        Route::get('/users', [AdminUserController::class, 'index'])->name('admin.users');
        Route::get('/users/export', [AdminUserController::class, 'export'])->name('admin.users.export');
        Route::post('/users', [AdminUserController::class, 'store'])->name('admin.users.store');
        Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('admin.users.update');
        Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('admin.users.destroy');
    });

    Route::middleware('admin.permission:admin.bookings.manage')->group(function () {
        Route::get('/bookings', [AdminBookingController::class, 'index'])->name('admin.bookings');
        Route::get('/bookings/export', [AdminBookingController::class, 'export'])->name('admin.bookings.export');
        Route::get('/bookings/{booking}', [AdminBookingController::class, 'show'])->name('admin.bookings.show');
        Route::put('/bookings/{booking}/status', [AdminBookingController::class, 'updateStatus'])->name('admin.bookings.status');
        Route::put('/bookings/{booking}/refund', [AdminBookingController::class, 'updateRefundStatus'])->name('admin.bookings.refund');
    });
    Route::middleware('admin.permission:admin.inventory.manage')->group(function () {
        Route::get('/reviews', [AdminReviewController::class, 'index'])->name('admin.reviews');
        Route::put('/reviews/{review}', [AdminReviewController::class, 'update'])->name('admin.reviews.update');
        Route::delete('/reviews/{review}', [AdminReviewController::class, 'destroy'])->name('admin.reviews.destroy');
    });

    Route::middleware('admin.permission:admin.inventory.manage')->group(function () {
        Route::get('/packages', [AdminPackageController::class, 'index'])->name('admin.packages');
        Route::post('/packages', [AdminPackageController::class, 'store'])->name('admin.packages.store');
        Route::put('/packages/{package}', [AdminPackageController::class, 'update'])->name('admin.packages.update');
        Route::delete('/packages/{package}', [AdminPackageController::class, 'destroy'])->name('admin.packages.destroy');
        Route::resource('/hotels', AdminHotelController::class)->names('admin.hotels');
        Route::resource('/transport', AdminTransportController::class)->names('admin.transport');
        Route::resource('/coupons', AdminCouponController::class)->except(['show'])->names('admin.coupons');
    });

    Route::get('/notifications', [AdminNotificationController::class, 'index'])
        ->middleware('admin.permission:admin.notifications.view')
        ->name('admin.notifications');
    Route::post('/notifications/mark-all-read', [AdminNotificationController::class, 'markAllRead'])
        ->middleware('admin.permission:admin.notifications.view')
        ->name('admin.notifications.markAll');
    Route::patch('/notifications/{notification}/read', [AdminNotificationController::class, 'markRead'])
        ->middleware('admin.permission:admin.notifications.view')
        ->name('admin.notifications.read');

    Route::middleware('admin.permission:admin.payments.manage')->group(function () {
        Route::get('/payments', [AdminPaymentController::class, 'index'])->name('admin.payments');
        Route::get('/payments/{payment}', [AdminPaymentController::class, 'show'])->name('admin.payments.show');
    });
    Route::get('/reports', [AdminController::class, 'reports'])
        ->middleware('admin.permission:admin.reports.view')
        ->name('admin.reports');
    Route::middleware('admin.permission:admin.settings.manage')->group(function () {
        Route::get('/settings', [SettingsController::class, 'index'])->name('admin.settings');
        Route::post('/settings', [SettingsController::class, 'update'])->name('admin.settings.update');
    });
    Route::get('/activity', [AdminAuditLogController::class, 'index'])
        ->middleware('admin.permission:admin.audit.view')
        ->name('admin.activity');
    Route::middleware('admin.permission:admin.cms.manage')->group(function () {
        Route::get('/home-content', [AdminHomeContentController::class, 'edit'])->name('admin.home-content.edit');
        Route::put('/home-content', [AdminHomeContentController::class, 'update'])->name('admin.home-content.update');
        Route::get('/page-heroes', [AdminPageHeroController::class, 'index'])->name('admin.page-heroes.index');
        Route::get('/page-heroes/create', [AdminPageHeroController::class, 'create'])->name('admin.page-heroes.create');
        Route::post('/page-heroes', [AdminPageHeroController::class, 'store'])->name('admin.page-heroes.store');
        Route::get('/page-heroes/{pageHero}/edit', [AdminPageHeroController::class, 'edit'])->name('admin.page-heroes.edit');
        Route::put('/page-heroes/{pageHero}', [AdminPageHeroController::class, 'update'])->name('admin.page-heroes.update');
        Route::delete('/page-heroes/{pageHero}', [AdminPageHeroController::class, 'destroy'])->name('admin.page-heroes.destroy');
        Route::resource('/experiences', AdminExperienceController::class)->names('admin.experiences');
        Route::resource('/stories', AdminStoryController::class)->names('admin.stories');
    });
});
