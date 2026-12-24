<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CabinetController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PortalController;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/services', [HomeController::class, 'services'])->name('services');
Route::get('/executors', [HomeController::class, 'executors'])->name('executors');
Route::get('/executor/{id}', [HomeController::class, 'executor'])->whereNumber('id')->name('executors.show');
Route::get('/how', [HomeController::class, 'how'])->name('how');
Route::get('/contacts', [HomeController::class, 'contacts'])->name('contacts');
Route::post('/contacts', [HomeController::class, 'sendFeedback'])->name('contacts.send');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/cabinet', [CabinetController::class, 'index'])->name('cabinet');
Route::get('/cabinet/customer', [CabinetController::class, 'customer'])->name('cabinet.customer');
Route::post('/cabinet/account', [CabinetController::class, 'updateAccount'])->name('cabinet.account.update');
Route::post('/cabinet/customer', [CabinetController::class, 'updateCustomer'])->name('cabinet.customer.update');
Route::get('/cabinet/executor', [CabinetController::class, 'executor'])->name('cabinet.executor');
Route::post('/cabinet/executor', [CabinetController::class, 'updateExecutor'])->name('cabinet.executor.update');

Route::get('/cabinet/requests/create', [PortalController::class, 'createRequest'])->name('requests.create');
Route::post('/cabinet/requests', [PortalController::class, 'storeRequest'])->name('requests.store');
Route::get('/cabinet/requests/{id}', [PortalController::class, 'showRequest'])->whereNumber('id')->name('requests.show');
Route::get('/cabinet/requests/{id}/edit', [PortalController::class, 'editRequest'])->whereNumber('id')->name('requests.edit');
Route::post('/cabinet/requests/{id}/edit', [PortalController::class, 'updateRequest'])->whereNumber('id')->name('requests.update');
Route::post('/cabinet/requests/{id}/cancel', [PortalController::class, 'cancelRequest'])->whereNumber('id')->name('requests.cancel');
Route::post('/cabinet/offers/{id}/accept', [PortalController::class, 'acceptOffer'])->whereNumber('id')->name('offers.accept');
Route::post('/cabinet/offers/{id}/save', [PortalController::class, 'saveOffer'])->whereNumber('id')->name('offers.save');
Route::post('/cabinet/offers/{id}/withdraw', [PortalController::class, 'withdrawOffer'])->whereNumber('id')->name('offers.withdraw');
Route::post('/cabinet/requests/{id}/offer', [PortalController::class, 'storeOffer'])->whereNumber('id')->name('offers.store');
Route::post('/cabinet/requests/{id}/stages', [PortalController::class, 'storeStage'])->whereNumber('id')->name('stages.store');
Route::post('/cabinet/stages/{id}', [PortalController::class, 'updateStage'])->whereNumber('id')->name('stages.update');
Route::post('/cabinet/stages/{id}/decision', [PortalController::class, 'reviewStage'])->whereNumber('id')->name('stages.decision');
Route::post('/cabinet/requests/{id}/send-review', [PortalController::class, 'sendOrderForReview'])->whereNumber('id')->name('orders.review');
Route::post('/cabinet/requests/{id}/complete', [PortalController::class, 'completeOrder'])->whereNumber('id')->name('orders.complete');
Route::post('/cabinet/requests/{id}/return', [PortalController::class, 'returnOrder'])->whereNumber('id')->name('orders.return');
Route::post('/cabinet/requests/{id}/review', [PortalController::class, 'storeReview'])->whereNumber('id')->name('reviews.store');
Route::post('/cabinet/executor/services', [PortalController::class, 'storeExecutorService'])->name('executor.services.store');
Route::post('/cabinet/executor/services/{id}', [PortalController::class, 'updateExecutorService'])->whereNumber('id')->name('executor.services.update');
Route::post('/cabinet/executor/services/{id}/delete', [PortalController::class, 'deleteExecutorService'])->whereNumber('id')->name('executor.services.delete');
Route::post('/cabinet/executor/portfolio', [PortalController::class, 'storePortfolio'])->name('executor.portfolio.store');
Route::post('/cabinet/executor/portfolio/{id}', [PortalController::class, 'updatePortfolio'])->whereNumber('id')->name('executor.portfolio.update');
Route::post('/cabinet/executor/portfolio/{id}/delete', [PortalController::class, 'deletePortfolio'])->whereNumber('id')->name('executor.portfolio.delete');
Route::get('/cabinet/tickets', [PortalController::class, 'tickets'])->name('tickets.index');
Route::post('/cabinet/tickets', [PortalController::class, 'storeTicket'])->name('tickets.store');
Route::get('/cabinet/tickets/{id}', [PortalController::class, 'showTicket'])->whereNumber('id')->name('tickets.show');
Route::post('/cabinet/tickets/{id}', [PortalController::class, 'replyTicket'])->whereNumber('id')->name('tickets.reply');

Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications');
Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
Route::post('/notifications/{id}/read', [NotificationController::class, 'read'])->whereNumber('id')->name('notifications.read');

Route::get('/admin', function () {
    abort_unless(auth()->check() && auth()->user()->role === 'admin', 403);
    return redirect()->route('admin.moderation');
})->name('admin.dashboard');
Route::get('/admin/moderation', [AdminController::class, 'moderation'])->name('admin.moderation');
Route::get('/admin/content-moderation', [AdminController::class, 'contentModeration'])->name('admin.content-moderation');
Route::post('/admin/content-moderation/{type}/{id}', [AdminController::class, 'updateContentModeration'])->whereNumber('id')->name('admin.content-moderation.update');
Route::post('/admin/moderation/{id}', [AdminController::class, 'updateModeration'])->whereNumber('id')->name('admin.moderation.update');
Route::get('/admin/users', [AdminController::class, 'users'])->name('admin.users');
Route::get('/admin/users/{id}', [AdminController::class, 'user'])->whereNumber('id')->name('admin.users.show');
Route::post('/admin/users/{id}', [AdminController::class, 'saveUser'])->whereNumber('id')->name('admin.users.save');
Route::post('/admin/users/{id}/toggle', [AdminController::class, 'toggleUser'])->whereNumber('id')->name('admin.users.toggle');
Route::get('/admin/requests', [AdminController::class, 'requests'])->name('admin.requests');
Route::post('/admin/requests/{id}/toggle', [AdminController::class, 'toggleRequest'])->whereNumber('id')->name('admin.requests.toggle');
Route::get('/admin/categories', [AdminController::class, 'categories'])->name('admin.categories');
Route::post('/admin/categories', [AdminController::class, 'saveCategory'])->name('admin.categories.save');
Route::post('/admin/categories/{id}/toggle', [AdminController::class, 'toggleCategory'])->whereNumber('id')->name('admin.categories.toggle');
Route::post('/admin/categories/{id}/delete', [AdminController::class, 'deleteCategory'])->whereNumber('id')->name('admin.categories.delete');
Route::get('/admin/subcategories', [AdminController::class, 'subcategories'])->name('admin.subcategories');
Route::post('/admin/subcategories', [AdminController::class, 'saveSubcategory'])->name('admin.subcategories.save');
Route::post('/admin/subcategories/{id}/toggle', [AdminController::class, 'toggleSubcategory'])->whereNumber('id')->name('admin.subcategories.toggle');
Route::post('/admin/subcategories/{id}/delete', [AdminController::class, 'deleteSubcategory'])->whereNumber('id')->name('admin.subcategories.delete');
Route::get('/admin/services', [AdminController::class, 'services'])->name('admin.services');
Route::post('/admin/services', [AdminController::class, 'saveService'])->name('admin.services.save');
Route::post('/admin/services/{id}/toggle', [AdminController::class, 'toggleService'])->whereNumber('id')->name('admin.services.toggle');
Route::get('/admin/reviews', [AdminController::class, 'reviews'])->name('admin.reviews');
Route::get('/admin/feedback', [AdminController::class, 'feedback'])->name('admin.feedback');
Route::post('/admin/reviews/{id}/toggle', [AdminController::class, 'toggleReview'])->whereNumber('id')->name('admin.reviews.toggle');
Route::get('/admin/tickets', [AdminController::class, 'tickets'])->name('admin.tickets');
Route::get('/admin/tickets/{id}', [AdminController::class, 'ticket'])->whereNumber('id')->name('admin.tickets.show');
Route::post('/admin/tickets/{id}', [AdminController::class, 'answerTicket'])->whereNumber('id')->name('admin.tickets.answer');
