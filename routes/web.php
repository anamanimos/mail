<?php

use App\Http\Controllers\AdminDomainController;
use App\Http\Controllers\AdminSsoController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\EmailTemplateController;
use App\Http\Controllers\InboxController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SsoController;
use Illuminate\Support\Facades\Route;

// Damai Jaya ERP SSO Routes
Route::get('/auth/sso/redirect', [SsoController::class, 'redirect'])->name('sso.redirect');
Route::get('/auth/sso', [SsoController::class, 'callback'])->name('sso.callback');
Route::get('/auth/sso/callback', [SsoController::class, 'callback'])->name('sso.oidc.callback');

// Public Guest Auth Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Authenticated Application Routes
Route::middleware(['auth', 'active.user'])->group(function () {
    Route::get('/', [InboxController::class, 'index'])->name('home');
    Route::post('/addresses', [InboxController::class, 'openOrCreateAddress'])->name('addresses.open');
    Route::post('/addresses/{address}/transfer', [InboxController::class, 'transferAddress'])->name('addresses.transfer');
    Route::delete('/addresses/{address}', [InboxController::class, 'destroyAddress'])->name('addresses.destroy');
    Route::post('/messages/send', [InboxController::class, 'sendMessage'])->name('messages.send');
    Route::delete('/messages/{message}', [InboxController::class, 'destroyMessage'])->name('messages.destroy');
    Route::get('/attachments/{attachment}', [InboxController::class, 'downloadAttachment'])->name('attachments.download');
    Route::get('/api/inbox/{address}/messages', [InboxController::class, 'pollMessages'])->name('api.inbox.poll');

    // Database Email (Kontak & Kategori)
    Route::get('/contacts', [ContactController::class, 'index'])->name('contacts.index');
    Route::get('/contacts/import-template', [ContactController::class, 'downloadTemplate'])->name('contacts.import-template');
    Route::post('/contacts/import', [ContactController::class, 'import'])->name('contacts.import');
    Route::post('/contacts', [ContactController::class, 'store'])->name('contacts.store');
    Route::put('/contacts/{contact}', [ContactController::class, 'update'])->name('contacts.update');
    Route::delete('/contacts/{contact}', [ContactController::class, 'destroy'])->name('contacts.destroy');
    Route::post('/contacts/categories', [ContactController::class, 'storeCategory'])->name('contacts.categories.store');
    Route::delete('/contacts/categories/{category}', [ContactController::class, 'destroyCategory'])->name('contacts.categories.destroy');

    // Template Email
    Route::get('/templates', [EmailTemplateController::class, 'index'])->name('templates.index');
    Route::post('/templates', [EmailTemplateController::class, 'store'])->name('templates.store');
    Route::put('/templates/{template}', [EmailTemplateController::class, 'update'])->name('templates.update');
    Route::delete('/templates/{template}', [EmailTemplateController::class, 'destroy'])->name('templates.destroy');

    Route::middleware('admin')->group(function () {
        Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
        Route::get('/settings/sso', [SettingsController::class, 'sso'])->name('settings.sso');
        Route::get('/settings/users', [SettingsController::class, 'users'])->name('settings.users');
        Route::get('/settings/domains', [SettingsController::class, 'domains'])->name('settings.domains');
        Route::get('/settings/resend', [SettingsController::class, 'resend'])->name('settings.resend');
        Route::post('/settings/resend', [SettingsController::class, 'updateResend'])->name('settings.resend.update');
        Route::post('/settings/resend/test', [SettingsController::class, 'testResend'])->name('settings.resend.test');
        Route::post('/settings/resend/sync-domains', [SettingsController::class, 'syncResendDomains'])->name('settings.resend.sync-domains');
        Route::get('/settings/mailtrap', [SettingsController::class, 'mailtrap'])->name('settings.mailtrap');
        Route::post('/settings/mailtrap', [SettingsController::class, 'updateMailtrap'])->name('settings.mailtrap.update');
        Route::post('/settings/mailtrap/test', [SettingsController::class, 'testMailtrap'])->name('settings.mailtrap.test');
        Route::post('/settings/users', [SettingsController::class, 'storeUser'])->name('settings.users.store');
        Route::patch('/settings/users/{user}', [SettingsController::class, 'updateUser'])->name('settings.users.update');
        Route::delete('/settings/users/{user}', [SettingsController::class, 'destroyUser'])->name('settings.users.destroy');
        Route::post('/settings/users/erp', [SettingsController::class, 'fetchErpUsers'])->name('settings.users.erp');
        Route::post('/settings/users/import-erp', [SettingsController::class, 'importErpUsers'])->name('settings.users.import-erp');
    });

    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/domains', [AdminDomainController::class, 'index'])->name('domains.index');
        Route::post('/domains', [AdminDomainController::class, 'store'])->name('domains.store');
        Route::post('/domains/{mailDomain}/default', [AdminDomainController::class, 'setDefault'])->name('domains.default');
        Route::post('/domains/{mailDomain}/toggle', [AdminDomainController::class, 'toggleActive'])->name('domains.toggle');
        Route::delete('/domains/{mailDomain}', [AdminDomainController::class, 'destroy'])->name('domains.destroy');

        Route::get('/sso', [AdminSsoController::class, 'index'])->name('sso.index');
        Route::post('/sso', [AdminSsoController::class, 'update'])->name('sso.update');
        Route::post('/sso/test', [AdminSsoController::class, 'test'])->name('sso.test');
    });
});
