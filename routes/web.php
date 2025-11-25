<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;

// Chuyển hướng gốc tới trang đăng nhập hoặc dashboard
Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('cloody.dashboard');
    }
    return redirect()->route('login');
});

Route::get('/dashboard', function () {
    return redirect()->route('cloody.dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Các route Cloody
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\FileUploadController;
use App\Http\Controllers\FolderController;
use App\Http\Controllers\FileShareController;
use App\Http\Controllers\FolderShareController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminUsersController;
use App\Http\Controllers\AdminCategoriesController;
use App\Http\Controllers\AdminFilesController;
use App\Http\Controllers\AdminFoldersController;
use App\Http\Controllers\AdminGroupsController;
use App\Http\Controllers\AdminSharesController;
use App\Http\Controllers\AdminTrashController;
use App\Http\Controllers\AdminReportsController;
use App\Http\Controllers\UserProfileController;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\StoragePlansController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\AdminStoragePlansController;

// Các route Cloody - Yêu cầu đăng nhập
Route::middleware(['auth'])->prefix('cloody')->group(function () {
    // Dashboard & Tệp
    Route::get('/', [DashboardController::class, 'index'])->name('cloody.dashboard');
    Route::get('/files', [FileController::class, 'index'])->name('cloody.files');
    Route::get('/shared', [FileController::class, 'shared'])->name('cloody.shared');
    Route::get('/recent', [FileController::class, 'recent'])->name('cloody.recent');
    Route::get('/favorites', [FileController::class, 'favorites'])->name('cloody.favorites');
    Route::get('/trash', [FileController::class, 'trash'])->name('cloody.trash');
    Route::post('/trash/cleanup', [FileController::class, 'cleanupTrash'])->name('cloody.trash.cleanup');
    // Hành động hàng loạt cho Thùng rác
    Route::post('/trash/folders/bulk-restore', [FolderController::class, 'bulkRestore'])->name('cloody.trash.folders.bulk-restore');
    Route::post('/trash/folders/bulk-force-delete', [FolderController::class, 'bulkForceDelete'])->name('cloody.trash.folders.bulk-force-delete');
    Route::post('/trash/files/bulk-restore', [FileUploadController::class, 'bulkRestore'])->name('cloody.trash.files.bulk-restore');
    Route::post('/trash/files/bulk-force-delete', [FileUploadController::class, 'bulkForceDelete'])->name('cloody.trash.files.bulk-force-delete');

    // Tải lên & Quản lý tệp
    Route::post('/files/upload', [FileUploadController::class, 'store'])
        ->middleware('rate.limit.upload')
        ->name('cloody.files.upload');
    Route::post('/files/check-duplicates', [FileUploadController::class, 'checkDuplicates'])->name('cloody.files.check-duplicates');
    Route::post('/files/bulk-delete', [FileUploadController::class, 'bulkDelete'])->name('cloody.files.bulk-delete');
    Route::get('/files/{id}/view', [FileUploadController::class, 'view'])->name('cloody.files.view');
    Route::get('/files/{id}/download', [FileUploadController::class, 'download'])->name('cloody.files.download');
    Route::put('/files/{id}', [FileUploadController::class, 'update'])->name('cloody.files.update');
    Route::delete('/files/{id}', [FileUploadController::class, 'destroy'])->name('cloody.files.delete');
    Route::post('/files/{id}/restore', [FileUploadController::class, 'restore'])->name('cloody.files.restore');
    Route::delete('/files/{id}/force', [FileUploadController::class, 'forceDelete'])->name('cloody.files.force-delete');
    Route::post('/files/{id}/favorite', [FileUploadController::class, 'toggleFavorite'])->name('cloody.files.favorite');

    // Thư mục
    Route::get('/folders', [FolderController::class, 'index'])->name('cloody.folders.index');
    Route::post('/folders/upload', [FolderController::class, 'uploadFolder'])
        ->middleware('rate.limit.upload')
        ->name('cloody.folders.upload');
    Route::post('/folders/check-duplicates', [FolderController::class, 'checkDuplicateFolders'])->name('cloody.folders.check-duplicates');
    Route::post('/folders/bulk-delete', [FolderController::class, 'bulkDelete'])->name('cloody.folders.bulk-delete');
    Route::get('/folders/{id}', [FolderController::class, 'show'])->name('cloody.folders.show');
    Route::get('/folders/{id}/files', [FolderController::class, 'getFiles'])->name('cloody.folders.files');
    Route::get('/folders/{id}/edit', [FolderController::class, 'edit'])->name('cloody.folders.edit');
    Route::post('/folders', [FolderController::class, 'store'])->name('cloody.folders.store');
    Route::put('/folders/{id}', [FolderController::class, 'update'])->name('cloody.folders.update');
    Route::delete('/folders/{id}', [FolderController::class, 'destroy'])->name('cloody.folders.destroy');
    Route::post('/folders/{id}/restore', [FolderController::class, 'restore'])->name('cloody.folders.restore');
    Route::delete('/folders/{id}/force', [FolderController::class, 'forceDelete'])->name('cloody.folders.force-delete');
    Route::post('/folders/{id}/favorite', [FolderController::class, 'toggleFavorite'])->name('cloody.folders.favorite');
    // Chia sẻ thư mục
    Route::post('/folders/{id}/share', [FolderShareController::class, 'store'])->name('cloody.folders.share');

    // Chia sẻ tệp
    Route::post('/files/{id}/share', [FileShareController::class, 'store'])->name('cloody.files.share');
    Route::get('/files/{id}/shares', [FileShareController::class, 'listShares'])->name('cloody.files.shares.list');
    Route::delete('/shares/{id}', [FileShareController::class, 'destroy'])->name('cloody.shares.revoke');
    
    // Trang người dùng
    Route::get('/user/profile', [UserProfileController::class, 'index'])->name('cloody.user.profile');
    Route::get('/users', function () { return view('pages.user.list'); })->name('cloody.user.list');
    Route::get('/users/add', function () { return view('pages.user.add'); })->name('cloody.user.add');

    // Nhóm (Groups)
    Route::get('/groups', [GroupController::class, 'index'])->name('groups.index');
    Route::get('/groups/discover', [GroupController::class, 'discover'])->name('groups.discover');
    Route::get('/groups/create', [GroupController::class, 'create'])->name('groups.create');
    Route::post('/groups', [GroupController::class, 'store'])->name('groups.store');
    Route::get('/groups/{group}', [GroupController::class, 'show'])->name('groups.show');
    Route::get('/groups/{group}/edit', [GroupController::class, 'edit'])->name('groups.edit');
    Route::put('/groups/{group}', [GroupController::class, 'update'])->name('groups.update');
    Route::delete('/groups/{group}', [GroupController::class, 'destroy'])->name('groups.destroy');
    
    // Quản lý thành viên nhóm
    Route::post('/groups/{group}/members', [GroupController::class, 'addMember'])->name('groups.members.add');
    Route::delete('/groups/{group}/members/{user}', [GroupController::class, 'removeMember'])->name('groups.members.remove');
    Route::patch('/groups/{group}/members/{user}/role', [GroupController::class, 'updateMemberRole'])->name('groups.members.update-role');
    Route::post('/groups/{group}/leave', [GroupController::class, 'leave'])->name('groups.leave');
    Route::post('/groups/{group}/join', [GroupController::class, 'requestJoin'])->name('groups.request-join');
    
    // Files & Folders của nhóm
    Route::get('/groups/{group}/files', [GroupController::class, 'files'])->name('groups.files');
    Route::post('/groups/{group}/files/share-file', [GroupController::class, 'shareFile'])->name('groups.files.share-file');
    Route::post('/groups/{group}/files/share-folder', [GroupController::class, 'shareFolder'])->name('groups.files.share-folder');
    Route::delete('/groups/{group}/files/{file}', [GroupController::class, 'removeFile'])->name('groups.files.remove-file');
    Route::delete('/groups/{group}/folders/{folder}', [GroupController::class, 'removeFolder'])->name('groups.files.remove-folder');

    // Ngôn ngữ (Language switch)
    Route::post('/locale/switch', [LocaleController::class, 'switch'])->name('locale.switch');
    
    // Gói lưu trữ (Storage Plans)
    Route::get('/storage/plans', [StoragePlansController::class, 'index'])->name('cloody.storage.plans');
    Route::post('/storage/upgrade', [StoragePlansController::class, 'upgrade'])->name('cloody.storage.upgrade');
    
    // Thanh toán (Payment) - Create yêu cầu đăng nhập
    Route::post('/payment/create', [PaymentController::class, 'create'])->name('cloody.payment.create');
});

// Payment callback, return và IPN - KHÔNG yêu cầu đăng nhập (VNPay gọi từ bên ngoài)
Route::prefix('cloody')->group(function () {
    Route::get('/payment/callback', [PaymentController::class, 'callback'])->name('cloody.payment.callback');
    Route::get('/payment/return', [PaymentController::class, 'return'])->name('cloody.payment.return');
    Route::post('/payment/ipn', [PaymentController::class, 'ipn'])->name('cloody.payment.ipn');
});

// Khu vực quản trị (Admin) - sử dụng cùng giao diện, yêu cầu đăng nhập + quyền admin
Route::middleware(['auth', 'admin'])->prefix('admin')->as('admin.')->group(function () {
    // /admin → Admin Dashboard
    Route::get('/', [AdminController::class, 'index'])->name('dashboard');

    // Quản lý người dùng trong admin
    Route::resource('users', AdminUsersController::class)->except(['show']);
    
    // Quản lý danh mục file trong admin
    Route::resource('categories', AdminCategoriesController::class)->except(['show', 'create', 'edit']);
    
    // Quản lý Files
    Route::get('/files', [AdminFilesController::class, 'index'])->name('files.index');
    Route::get('/files/{file}', [AdminFilesController::class, 'show'])->name('files.show');
    Route::delete('/files/{file}', [AdminFilesController::class, 'destroy'])->name('files.destroy');
    
    // Quản lý Folders
    Route::get('/folders', [AdminFoldersController::class, 'index'])->name('folders.index');
    Route::get('/folders/{folder}', [AdminFoldersController::class, 'show'])->name('folders.show');
    Route::delete('/folders/{folder}', [AdminFoldersController::class, 'destroy'])->name('folders.destroy');
    
    // Quản lý Groups
    Route::get('/groups', [AdminGroupsController::class, 'index'])->name('groups.index');
    Route::get('/groups/{group}', [AdminGroupsController::class, 'show'])->name('groups.show');
    Route::delete('/groups/{group}', [AdminGroupsController::class, 'destroy'])->name('groups.destroy');
    
    // Quản lý Shares
    Route::get('/shares', [AdminSharesController::class, 'index'])->name('shares.index');
    Route::delete('/shares/{id}', [AdminSharesController::class, 'destroy'])->name('shares.destroy');
    
    // Quản lý Trash
    Route::get('/trash', [AdminTrashController::class, 'index'])->name('trash.index');
    Route::post('/trash/{id}/restore', [AdminTrashController::class, 'restore'])->name('trash.restore');
    Route::delete('/trash/{id}', [AdminTrashController::class, 'destroy'])->name('trash.destroy');
    Route::delete('/trash', [AdminTrashController::class, 'empty'])->name('trash.empty');
    
    // Báo cáo & Thống kê
    Route::get('/reports', [AdminReportsController::class, 'index'])->name('reports.index');
    
    // Quản lý gói lưu trữ
    Route::get('/storage-plans', [AdminStoragePlansController::class, 'index'])->name('storage-plans.index');
    Route::post('/storage-plans/{id}/deactivate', [AdminStoragePlansController::class, 'deactivateSubscription'])->name('storage-plans.deactivate');
    Route::post('/storage-plans/{id}/activate', [AdminStoragePlansController::class, 'activateSubscription'])->name('storage-plans.activate');
    Route::delete('/storage-plans/{id}', [AdminStoragePlansController::class, 'deleteSubscription'])->name('storage-plans.delete');
});

// Liên kết chia sẻ công khai (không yêu cầu đăng nhập)
Route::get('/shared/{token}', [FileShareController::class, 'show'])->name('file.shared');
Route::get('/shared/{token}/download', [FileShareController::class, 'download'])->name('file.shared.download');

require __DIR__.'/auth.php';
