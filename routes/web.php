<?php

use App\Http\Controllers\Admin\ImpersonationController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AlertController;
use App\Http\Controllers\Auth\GuestController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BoardController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\LabelController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\NavOrderController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StatusController;
use App\Http\Controllers\SubtaskController;
use App\Http\Controllers\SummaryController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TransferController;
use Illuminate\Support\Facades\Route;

Route::pattern('project', '[0-9]+');
Route::pattern('contact', '[0-9]+');
Route::pattern('user', '[0-9]+');
Route::pattern('task', '[0-9]+');
Route::pattern('member', '[0-9]+');
Route::pattern('invitation', '[0-9]+');

Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'));
Route::get('/language/{locale}', LocaleController::class)->name('locale.switch');
Route::get('/invitations/{token}', InvitationController::class)->where('token', '[A-Za-z0-9]{48}')->middleware('throttle:auth')->name('invitations.show');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:auth')->name('login.attempt');
    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:auth')->name('register.store');
    Route::post('/guest', GuestController::class)->middleware('throttle:auth')->name('guest.start');
    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:auth')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:auth')->name('password.update');
});

Route::middleware(['auth', 'throttle:mutations'])->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::delete('/impersonate', [ImpersonationController::class, 'stop'])->name('impersonate.stop');
    Route::get('/dashboard', HomeController::class)->name('dashboard');
    Route::get('/summary', SummaryController::class)->name('summary');
    Route::post('/alerts/dismiss', [AlertController::class, 'dismiss'])->name('alerts.dismiss');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::post('/profile/photo', [ProfileController::class, 'updatePhoto'])->name('profile.photo');
    Route::delete('/profile/photo', [ProfileController::class, 'destroyPhoto'])->name('profile.photo.destroy');
    Route::get('/users/{user}/photo', [ProfileController::class, 'photo'])->name('users.photo');
    Route::post('/profile/claim', [ProfileController::class, 'claim'])->middleware('throttle:auth')->name('profile.claim');

    Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::put('/settings/instance', [SettingsController::class, 'instance'])->middleware('superadmin')->name('settings.instance');

    Route::put('/nav-order', [NavOrderController::class, 'update'])->name('nav-order.update');
    Route::delete('/nav-order', [NavOrderController::class, 'destroy'])->name('nav-order.destroy');

    Route::get('/contacts', [ContactController::class, 'index'])->name('contacts.index');
    Route::post('/contacts', [ContactController::class, 'store'])->name('contacts.store');
    Route::middleware('can:manage,contact')->group(function () {
        Route::get('/contacts/{contact}/edit', [ContactController::class, 'edit'])->name('contacts.edit');
        Route::put('/contacts/{contact}', [ContactController::class, 'update'])->name('contacts.update');
        Route::delete('/contacts/{contact}', [ContactController::class, 'destroy'])->name('contacts.destroy');
    });
    Route::get('/contacts/{contact}/photo', [ContactController::class, 'photo'])->middleware('can:view,contact')->name('contacts.photo');

    Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::get('/projects/create', [ProjectController::class, 'create'])->name('projects.create');
    Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
    Route::post('/projects/sample', [ProjectController::class, 'sample'])->name('projects.sample');
    Route::get('/projects/export', [TransferController::class, 'exportAll'])->name('projects.export-all');
    Route::post('/projects/import', [TransferController::class, 'import'])->middleware('throttle:10,1')->name('projects.import');

    Route::prefix('/projects/{project}')->name('projects.')->middleware('can:view,project')->scopeBindings()->group(function () {
        Route::get('/', [BoardController::class, 'show'])->name('show');
        Route::get('/board/sync', [BoardController::class, 'sync'])->name('board.sync');
        Route::patch('/favorite', [ProjectController::class, 'favorite'])->name('favorite');
        Route::get('/export', [TransferController::class, 'export'])->name('export');
        Route::delete('/leave', [MemberController::class, 'leave'])->name('leave');
        Route::get('/tasks/{task}', [TaskController::class, 'show'])->name('tasks.show');
        Route::get('/tasks/{task}/version', [TaskController::class, 'version'])->name('tasks.version');

        Route::middleware('can:edit,project')->group(function () {
            Route::post('/board/move', [BoardController::class, 'move'])->name('board.move');

            Route::post('/tasks', [TaskController::class, 'store'])->name('tasks.store');
            Route::patch('/tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
            Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');

            Route::post('/tasks/{task}/subtasks', [SubtaskController::class, 'store'])->name('subtasks.store');
            Route::patch('/tasks/{task}/subtasks/{subtask}', [SubtaskController::class, 'update'])->whereNumber('subtask')->name('subtasks.update');
            Route::delete('/tasks/{task}/subtasks/{subtask}', [SubtaskController::class, 'destroy'])->whereNumber('subtask')->name('subtasks.destroy');

            Route::post('/tasks/{task}/comments', [CommentController::class, 'store'])->name('comments.store');
            Route::put('/tasks/{task}/comments/{comment}', [CommentController::class, 'update'])->whereNumber('comment')->name('comments.update');
            Route::delete('/tasks/{task}/comments/{comment}', [CommentController::class, 'destroy'])->whereNumber('comment')->name('comments.destroy');
        });

        Route::middleware('can:manage,project')->group(function () {
            Route::get('/settings', [ProjectController::class, 'edit'])->name('edit');
            Route::put('/', [ProjectController::class, 'update'])->name('update');
            Route::delete('/', [ProjectController::class, 'destroy'])->name('destroy');
            Route::patch('/archive', [ProjectController::class, 'archive'])->name('archive');

            Route::post('/statuses', [StatusController::class, 'store'])->name('statuses.store');
            Route::put('/statuses/order', [StatusController::class, 'reorder'])->name('statuses.reorder');
            Route::put('/statuses/{status}', [StatusController::class, 'update'])->whereNumber('status')->name('statuses.update');
            Route::delete('/statuses/{status}', [StatusController::class, 'destroy'])->whereNumber('status')->name('statuses.destroy');

            Route::post('/labels', [LabelController::class, 'store'])->name('labels.store');
            Route::put('/labels/{label}', [LabelController::class, 'update'])->whereNumber('label')->name('labels.update');
            Route::delete('/labels/{label}', [LabelController::class, 'destroy'])->whereNumber('label')->name('labels.destroy');

            Route::post('/members', [MemberController::class, 'store'])->middleware('throttle:20,1')->name('members.store');
            Route::patch('/members/{member}', [MemberController::class, 'update'])->name('members.update');
            Route::delete('/members/{member}', [MemberController::class, 'destroy'])->name('members.destroy');
            Route::patch('/members/{member}/owner', [MemberController::class, 'transfer'])->name('members.transfer');
            Route::delete('/invitations/{invitation}', [MemberController::class, 'cancel'])->name('invitations.destroy');
        });
    });

    Route::prefix('/admin')->name('admin.')->middleware('superadmin')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::patch('/users/{user}/active', [UserController::class, 'toggleActive'])->name('users.active');
        Route::patch('/users/{user}/role', [UserController::class, 'toggleRole'])->name('users.role');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        Route::post('/users/{user}/impersonate', [ImpersonationController::class, 'start'])->name('users.impersonate');
        Route::delete('/guests', [UserController::class, 'purgeGuests'])->name('guests.purge');
    });
});
