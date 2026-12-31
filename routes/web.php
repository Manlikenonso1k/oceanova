<?php

use App\Http\Controllers\BookingController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\GroupEnquiryController;
use App\Http\Controllers\GuestPageController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MembershipController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProcurementTemplateController;
use App\Http\Controllers\RedirectController;
use App\Http\Controllers\RoomBookingController;
use App\Http\Controllers\SpaceBookingController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::view('/about', 'about')->name('about');
Route::redirect('/chef', '/about')->name('chef');
Route::get('/menu', [MenuController::class, 'index'])->name('menu');
Route::get('/menu/pdf-view', [MenuController::class, 'pdfView'])->name('menu.pdf-view');
Route::view('/reservation', 'reservation')->name('reservation');
Route::redirect('/blog', '/')->name('blog');
Route::redirect('/blog-single', '/')->name('blog.single');
Route::view('/contact', 'contact')->name('contact');

Route::get('/rooms', [RoomBookingController::class, 'index'])->name('rooms');
Route::get('/tents', [SpaceBookingController::class, 'index'])->name('tents');
Route::get('/groups', [GroupEnquiryController::class, 'create'])->name('groups');
Route::get('/membership', [MembershipController::class, 'index'])->name('membership');

Route::middleware('throttle:60,1,prices')->group(function (): void {
    Route::get('/price/room', [RoomBookingController::class, 'price'])->name('price.room');
    Route::get('/price/tent', [SpaceBookingController::class, 'price'])->name('price.tent');
    Route::get('/calendar/{type}/{slug}', CalendarController::class)->whereIn('type', ['room', 'tent'])->name('calendar');
});

Route::middleware('throttle:10,1,forms')->group(function (): void {
    Route::post('/booking', [BookingController::class, 'store'])->name('booking.store');
    Route::post('/newsletter/subscribe', [NewsletterController::class, 'store'])->name('newsletter.subscribe');
    Route::post('/contact', [ContactController::class, 'store'])->name('contact.store');
    Route::post('/rooms', [RoomBookingController::class, 'store'])->name('rooms.store');
    Route::post('/tents', [SpaceBookingController::class, 'store'])->name('tents.store');
    Route::post('/groups', [GroupEnquiryController::class, 'store'])->name('groups.store');
    Route::post('/membership', [MembershipController::class, 'store'])->name('membership.store');
    Route::post('/membership/renew', [MembershipController::class, 'renew'])->name('membership.renew');
});

// Pages about one guest. The link is signed, so ids cannot be guessed.
Route::middleware('signed')->group(function (): void {
    Route::get('/my-booking/{type}/{id}', [GuestPageController::class, 'booking'])->whereIn('type', ['room', 'tent'])->name('booking.show');
    Route::post('/my-booking/{type}/{id}/pay', [GuestPageController::class, 'payBooking'])->whereIn('type', ['room', 'tent'])->name('booking.pay');
    Route::get('/my-quote/{quote}', [GuestPageController::class, 'quote'])->name('quote.show');
    Route::post('/my-quote/{quote}/pay', [GuestPageController::class, 'payQuote'])->name('quote.pay');
    Route::match(['get', 'post'], '/newsletter/unsubscribe/{subscriber}', [NewsletterController::class, 'unsubscribe'])->name('newsletter.unsubscribe');
    Route::get('/my-membership/{membership}', [MembershipController::class, 'show'])->name('membership.show');
});

Route::match(['get', 'post'], '/payments/tgi/callback', [PaymentController::class, 'tgiCallback'])->name('payments.tgi.callback');
Route::get('/payments/paystack/callback', [PaymentController::class, 'paystackCallback'])->name('payments.paystack.callback');
Route::post('/webhooks/tgi', [PaymentController::class, 'tgiWebhook'])->middleware('throttle:120,1')->name('webhooks.tgi');
Route::post('/webhooks/paystack', [PaymentController::class, 'paystackWebhook'])->name('webhooks.paystack');
Route::get('/track-redirect', RedirectController::class)->name('track.redirect');

Route::middleware(['auth', 'role:procurement_officer,admin,super_admin'])
	->group(function (): void {
		Route::get('/admin/procurements/live-template', [ProcurementTemplateController::class, 'index'])
			->name('procurements.live-template');

		Route::post('/admin/procurements/live-template', [ProcurementTemplateController::class, 'store'])
			->name('procurements.live-template.store');

		Route::post('/admin/supplier/update/{supplier}', [\App\Http\Controllers\SupplierController::class, 'updateName'])
			->name('admin.supplier.update');
	});

Route::middleware(['auth'])->group(function (): void {
    Route::get('/dashboard/bookings', [BookingController::class, 'index'])->name('bookings.index');
});
