<?php

namespace App\Http\Controllers;

use App\Models\File;
use App\Models\Folder;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AdminTrashController extends Controller
{
    /**
     * Display a listing of all trashed items.
     */
    public function index(Request $request)
    {
        // Lấy trashed files
        $filesQuery = File::with(['user', 'folder'])
            ->where('is_trash', true);

        // Lấy trashed folders
        $foldersQuery = Folder::with(['user', 'parent'])
            ->withCount(['files' => function ($q) {
                $q->where('is_trash', true);
            }])
            ->where('is_trash', true);

        // Tìm kiếm
        if ($request->filled('search')) {
            $search = $request->search;
            $filesQuery->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('original_name', 'like', "%{$search}%");
            });
            $foldersQuery->where('name', 'like', "%{$search}%");
        }

        // Lọc theo người dùng
        if ($request->filled('user_id')) {
            $filesQuery->where('user_id', $request->user_id);
            $foldersQuery->where('user_id', $request->user_id);
        }

        // Lọc theo loại
        if ($request->filled('type')) {
            if ($request->type === 'file') {
                $foldersQuery->whereRaw('1 = 0'); // Không lấy folders
            } elseif ($request->type === 'folder') {
                $filesQuery->whereRaw('1 = 0'); // Không lấy files
            }
        }

        // Sắp xếp
        $sortBy = $request->get('sort', 'trashed_at');
        $sortOrder = $request->get('order', 'desc');
        
        $allowedSorts = ['name', 'trashed_at', 'size'];
        if (in_array($sortBy, $allowedSorts)) {
            $filesQuery->orderBy($sortBy, $sortOrder);
            $foldersQuery->orderBy($sortBy, $sortOrder);
        } else {
            $filesQuery->orderBy('trashed_at', 'desc');
            $foldersQuery->orderBy('trashed_at', 'desc');
        }

        // Lấy dữ liệu
        $files = $filesQuery->get()->map(function($file) {
            $file->item_type = 'file';
            return $file;
        });

        $folders = $foldersQuery->get()->map(function($folder) {
            $folder->item_type = 'folder';
            return $folder;
        });

        // Gộp và sắp xếp
        $allItems = $files->concat($folders)->sortByDesc('trashed_at');

        // Phân trang thủ công
        $perPage = 20;
        $currentPage = $request->get('page', 1);
        $total = $allItems->count();
        $items = $allItems->forPage($currentPage, $perPage)->values();

        $paginator = new \Illuminate\Pagination\LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        // Thống kê
        $stats = [
            'total_files' => File::where('is_trash', true)->count(),
            'total_folders' => Folder::where('is_trash', true)->count(),
            'total_size' => File::where('is_trash', true)->sum('size'),
            'oldest_trash' => File::where('is_trash', true)
                ->orderBy('trashed_at', 'asc')
                ->value('trashed_at'),
        ];

        // Lấy danh sách users cho filter
        $users = User::orderBy('name')->get();

        return view('pages.admin.trash.index', compact('paginator', 'stats', 'users'));
    }

    /**
     * Restore item from trash.
     */
    public function restore(Request $request, $id)
    {
        $type = $request->input('type', 'file');
        
        try {
            if ($type === 'folder') {
                $folder = Folder::findOrFail($id);
                $this->restoreFolderRecursive($folder);
                return redirect()->route('admin.trash.index')
                    ->with('status', __('common.folder_restored_successfully'));
            } else {
                $file = File::findOrFail($id);
                $file->update([
                    'is_trash' => false,
                    'trashed_at' => null,
                ]);
                return redirect()->route('admin.trash.index')
                    ->with('status', __('common.file_restored_successfully'));
            }
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', __('common.error_restoring_item') . ': ' . $e->getMessage());
        }
    }

    /**
     * Recursively restore folder and all its contents.
     */
    private function restoreFolderRecursive($folder)
    {
        // Khôi phục tất cả file trong thư mục này
        $folder->files()->update([
            'is_trash' => false,
            'trashed_at' => null,
        ]);

        // Đệ quy khôi phục tất cả thư mục con
        foreach ($folder->children as $childFolder) {
            $this->restoreFolderRecursive($childFolder);
        }

        // Cuối cùng, khôi phục thư mục này
        $folder->update([
            'is_trash' => false,
            'trashed_at' => null,
        ]);
    }

    /**
     * Permanently delete item from trash.
     */
    public function destroy(Request $request, $id)
    {
        $type = $request->input('type', 'file');
        
        try {
            if ($type === 'folder') {
                $folder = Folder::findOrFail($id);
                $this->deleteFolderRecursive($folder);
                $folder->delete();
                return redirect()->route('admin.trash.index')
                    ->with('status', __('common.folder_deleted_permanently'));
            } else {
                $file = File::findOrFail($id);
                // Xóa file vật lý
                if ($file->path && Storage::disk('public')->exists($file->path)) {
                    Storage::disk('public')->delete($file->path);
                }
                $file->delete();
                return redirect()->route('admin.trash.index')
                    ->with('status', __('common.file_deleted_permanently'));
            }
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', __('common.error_deleting_item') . ': ' . $e->getMessage());
        }
    }

    /**
     * Recursively delete folder and its children.
     */
    private function deleteFolderRecursive(Folder $folder)
    {
        foreach ($folder->children as $child) {
            // Xóa file trong thư mục con
            foreach ($child->files as $file) {
                if ($file->path && Storage::disk('public')->exists($file->path)) {
                    Storage::disk('public')->delete($file->path);
                }
                $file->delete();
            }
            
            // Đệ quy xóa thư mục con
            $this->deleteFolderRecursive($child);
            
            // Xóa thư mục con
            $child->delete();
        }

        // Xóa file trong thư mục này
        foreach ($folder->files as $file) {
            if ($file->path && Storage::disk('public')->exists($file->path)) {
                Storage::disk('public')->delete($file->path);
            }
            $file->delete();
        }
    }

    /**
     * Empty all trash items.
     */
    public function empty()
    {
        try {
            // Xóa tất cả files trong trash
            $files = File::where('is_trash', true)->get();
            foreach ($files as $file) {
                if ($file->path && Storage::disk('public')->exists($file->path)) {
                    Storage::disk('public')->delete($file->path);
                }
                $file->delete();
            }

            // Xóa tất cả folders trong trash (recursive)
            $folders = Folder::where('is_trash', true)->get();
            foreach ($folders as $folder) {
                $this->deleteFolderRecursive($folder);
                $folder->delete();
            }

            return redirect()->route('admin.trash.index')
                ->with('status', __('common.trash_emptied_successfully'));
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', __('common.error_deleting_item') . ': ' . $e->getMessage());
        }
    }
}

