# 📋 KẾ HOẠCH TẠO TRANG QUẢN LÝ TRONG ADMIN PANEL

## 🎯 Mục Tiêu
Tạo các trang quản lý trong Admin Panel (`/admin`) để quản lý toàn bộ nội dung và hoạt động của CloudBox user area (`/cloudbox`).

---

## 📊 PHÂN TÍCH HIỆN TRẠNG

### Admin Panel Hiện Có (`/admin`):
1. ✅ **Dashboard** - Thống kê tổng quan
2. ✅ **Quản lý Users** - CRUD người dùng
3. ✅ **Quản lý Categories** - CRUD danh mục file

### CloudBox User Area (`/cloudbox`):
1. **Dashboard** - Trang chủ người dùng
2. **Files** - Quản lý tất cả file
3. **Shared** - File đã chia sẻ
4. **Recent** - File gần đây
5. **Favorites** - File yêu thích
6. **Trash** - Thùng rác
7. **Folders** - Quản lý thư mục
8. **Groups** - Quản lý nhóm
9. **User Profile** - Hồ sơ người dùng

---

## 🚀 CÁC TRANG QUẢN LÝ ĐỀ XUẤT

### 1. 📁 **Quản Lý Files** (`/admin/files`)
**Mục đích**: Quản lý tất cả file trong hệ thống

**Tính năng**:
- ✅ Xem danh sách tất cả file (phân trang)
- ✅ Tìm kiếm file theo tên, loại, người dùng
- ✅ Lọc theo: người dùng, loại file, ngày tạo, kích thước
- ✅ Xem chi tiết file (thông tin, người sở hữu, dung lượng)
- ✅ Xóa file (có cảnh báo)
- ✅ Tải xuống file
- ✅ Xem file trực tiếp
- ✅ Thống kê: tổng số file, tổng dung lượng, file theo loại

**Route**: `GET /admin/files` → `AdminFilesController@index`

---

### 2. 📂 **Quản Lý Folders** (`/admin/folders`)
**Mục đích**: Quản lý tất cả thư mục trong hệ thống

**Tính năng**:
- ✅ Xem danh sách tất cả thư mục (cây thư mục)
- ✅ Tìm kiếm thư mục theo tên, người dùng
- ✅ Lọc theo: người dùng, ngày tạo, quyền riêng tư
- ✅ Xem chi tiết thư mục (nội dung, số file, dung lượng)
- ✅ Xóa thư mục (có cảnh báo)
- ✅ Xem cấu trúc thư mục con
- ✅ Thống kê: tổng số thư mục, thư mục theo người dùng

**Route**: `GET /admin/folders` → `AdminFoldersController@index`

---

### 3. 👥 **Quản Lý Groups** (`/admin/groups`)
**Mục đích**: Quản lý tất cả nhóm trong hệ thống

**Tính năng**:
- ✅ Xem danh sách tất cả nhóm
- ✅ Tìm kiếm nhóm theo tên, chủ sở hữu
- ✅ Lọc theo: chủ sở hữu, quyền riêng tư, số thành viên
- ✅ Xem chi tiết nhóm (thành viên, file, thư mục)
- ✅ Xóa nhóm (có cảnh báo)
- ✅ Quản lý thành viên nhóm (thêm/xóa/thay đổi vai trò)
- ✅ Thống kê: tổng số nhóm, nhóm theo chủ sở hữu

**Route**: `GET /admin/groups` → `AdminGroupsController@index`

---

### 4. 🔗 **Quản Lý Shares** (`/admin/shares`)
**Mục đích**: Quản lý tất cả chia sẻ (file và folder) trong hệ thống

**Tính năng**:
- ✅ Xem danh sách tất cả chia sẻ
- ✅ Phân loại: File Shares và Folder Shares
- ✅ Tìm kiếm theo: tên file/folder, người chia sẻ, người nhận
- ✅ Lọc theo: loại chia sẻ, quyền truy cập, trạng thái (active/expired)
- ✅ Xem chi tiết chia sẻ (link, token, hạn sử dụng)
- ✅ Thu hồi chia sẻ (revoke)
- ✅ Xem lịch sử chia sẻ
- ✅ Thống kê: tổng số chia sẻ, chia sẻ theo người dùng

**Route**: `GET /admin/shares` → `AdminSharesController@index`

---

### 5. 🗑️ **Quản Lý Trash** (`/admin/trash`)
**Mục đích**: Quản lý tất cả file và thư mục đã xóa trong hệ thống

**Tính năng**:
- ✅ Xem danh sách tất cả file/folder đã xóa
- ✅ Tìm kiếm theo: tên, người xóa, ngày xóa
- ✅ Lọc theo: loại (file/folder), người dùng, ngày xóa
- ✅ Khôi phục file/folder
- ✅ Xóa vĩnh viễn (có cảnh báo)
- ✅ Dọn dẹp thùng rác (xóa tất cả file cũ hơn X ngày)
- ✅ Thống kê: tổng số mục trong thùng rác, dung lượng

**Route**: `GET /admin/trash` → `AdminTrashController@index`

---

### 6. 📊 **Báo Cáo & Thống Kê** (`/admin/reports`)
**Mục đích**: Xem các báo cáo và thống kê chi tiết

**Tính năng**:
- ✅ **Thống kê người dùng**: 
  - Số file/folder mỗi người dùng
  - Dung lượng sử dụng mỗi người dùng
  - Hoạt động gần đây
- ✅ **Thống kê file**:
  - File theo loại (images, videos, documents...)
  - File theo kích thước
  - File theo ngày tạo
- ✅ **Thống kê lưu trữ**:
  - Tổng dung lượng hệ thống
  - Dung lượng theo người dùng
  - Dung lượng theo loại file
- ✅ **Thống kê hoạt động**:
  - Upload/download trong tháng
  - Chia sẻ trong tháng
  - Tạo nhóm trong tháng
- ✅ **Xuất báo cáo**: PDF, Excel

**Route**: `GET /admin/reports` → `AdminReportsController@index`

---

### 7. ⚙️ **Cài Đặt Hệ Thống** (`/admin/settings`)
**Mục đích**: Cấu hình các thiết lập hệ thống

**Tính năng**:
- ✅ **Cài đặt Upload**:
  - Kích thước file tối đa
  - Số file tối đa mỗi lần upload
  - Dung lượng tối đa mỗi người dùng
  - Dung lượng tối đa hệ thống
- ✅ **Cài đặt Bảo Mật**:
  - Rate limiting
  - Allowed/Blocked file types
  - Allowed/Blocked MIME types
- ✅ **Cài đặt Chia Sẻ**:
  - Thời gian hết hạn mặc định
  - Quyền truy cập mặc định
- ✅ **Cài đặt Khác**:
  - Tên hệ thống
  - Logo
  - Email notifications

**Route**: `GET /admin/settings` → `AdminSettingsController@index`

---

## 📝 CẤU TRÚC FILE CẦN TẠO

### Controllers:
```
app/Http/Controllers/
├── AdminFilesController.php
├── AdminFoldersController.php
├── AdminGroupsController.php
├── AdminSharesController.php
├── AdminTrashController.php
├── AdminReportsController.php
└── AdminSettingsController.php
```

### Views:
```
resources/views/pages/admin/
├── files/
│   └── index.blade.php
├── folders/
│   └── index.blade.php
├── groups/
│   └── index.blade.php
├── shares/
│   └── index.blade.php
├── trash/
│   └── index.blade.php
├── reports/
│   └── index.blade.php
└── settings/
    └── index.blade.php
```

### Routes:
```php
// routes/web.php
Route::middleware(['auth', 'admin'])->prefix('admin')->as('admin.')->group(function () {
    // ... existing routes ...
    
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
    Route::delete('/shares/{share}', [AdminSharesController::class, 'destroy'])->name('shares.destroy');
    
    // Quản lý Trash
    Route::get('/trash', [AdminTrashController::class, 'index'])->name('trash.index');
    Route::post('/trash/{id}/restore', [AdminTrashController::class, 'restore'])->name('trash.restore');
    Route::delete('/trash/{id}/force', [AdminTrashController::class, 'forceDelete'])->name('trash.force-delete');
    
    // Báo cáo & Thống kê
    Route::get('/reports', [AdminReportsController::class, 'index'])->name('reports.index');
    
    // Cài đặt hệ thống
    Route::get('/settings', [AdminSettingsController::class, 'index'])->name('settings.index');
    Route::post('/settings', [AdminSettingsController::class, 'update'])->name('settings.update');
});
```

---

## 🎨 GIAO DIỆN

### Sidebar Menu (Admin):
Thêm các menu mới vào sidebar admin:
- 📁 Quản lý Files
- 📂 Quản lý Folders
- 👥 Quản lý Groups
- 🔗 Quản lý Shares
- 🗑️ Quản lý Trash
- 📊 Báo cáo & Thống kê
- ⚙️ Cài đặt

### Layout:
- Sử dụng cùng layout với admin hiện tại
- Responsive design
- Tìm kiếm và lọc nâng cao
- Phân trang
- Export data (CSV, Excel)

---

## 🔒 BẢO MẬT

- ✅ Tất cả routes yêu cầu middleware `auth` và `admin`
- ✅ Validation đầy đủ cho tất cả input
- ✅ CSRF protection
- ✅ Rate limiting cho các hành động quan trọng
- ✅ Logging các hành động admin

---

## 📅 KẾ HOẠCH THỰC HIỆN

### Bước 1: Quản lý Files (Ưu tiên cao)
- Tạo controller và routes
- Tạo view với danh sách, tìm kiếm, lọc
- Thêm menu sidebar

### Bước 2: Quản lý Folders
- Tương tự Files

### Bước 3: Quản lý Groups
- Tương tự Files

### Bước 4: Quản lý Shares
- Tương tự Files

### Bước 5: Quản lý Trash
- Tương tự Files

### Bước 6: Báo cáo & Thống kê
- Tạo các biểu đồ và thống kê

### Bước 7: Cài đặt Hệ thống
- Form cấu hình và lưu vào config/database

---

## ❓ CÂU HỎI CẦN XÁC NHẬN

1. Bạn có muốn thêm tính năng **Export** (CSV, Excel) cho các danh sách không?
2. Bạn có muốn thêm tính năng **Bulk Actions** (xóa hàng loạt, khôi phục hàng loạt) không?
3. Bạn có muốn thêm **Activity Log** (nhật ký hoạt động) để theo dõi các hành động admin không?
4. Bạn có muốn thêm **Permissions** (phân quyền chi tiết) cho admin không? (ví dụ: admin chỉ xem, admin có thể xóa, admin có thể cấu hình...)
5. Bạn có muốn thêm **Notifications** (thông báo) khi admin thực hiện các hành động quan trọng không?

---

## ✅ XÁC NHẬN

Vui lòng xem xét kế hoạch trên và cho tôi biết:
1. Bạn có đồng ý với các trang quản lý đề xuất không?
2. Có trang nào bạn muốn thêm/bớt/sửa đổi không?
3. Bạn muốn bắt đầu với trang nào trước?
4. Bạn có muốn thêm các tính năng nào khác không?

Sau khi bạn xác nhận, tôi sẽ bắt đầu triển khai từng bước một! 🚀

