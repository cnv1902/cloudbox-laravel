<?php

namespace App\Http\Controllers;

use App\Models\Folder;
use App\Models\FolderShare;
use App\Models\User;
use App\Jobs\SendFolderShareNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FolderShareController extends Controller
{
    /**
     * Share folder with a user by email.
     */
    public function store(Request $request, $folderId)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $folder = Folder::findOrFail($folderId);

        // Chỉ chủ sở hữu mới được chia sẻ
        if (($folder->user_id ?? null) !== (Auth::id() ?? 0)) {
            abort(403, __('common.not_allowed_share_folder'));
        }

        $recipient = User::where('email', $request->email)->first();
        if (!$recipient) {
            return back()->withErrors(['email' => __('common.recipient_email_not_found')]);
        }

        $share = FolderShare::create([
            'folder_id' => $folder->id,
            'shared_by' => Auth::id() ?? 1,
            'shared_with' => $recipient->id,
            'permission' => 'view',
            'is_public' => false,
            'expires_at' => null,
        ]);

        // Generate share URL (for now, use a placeholder - can be extended later)
        $shareUrl = url('/cloody/shared?token=' . ($share->share_token ?? ''));

        // Queue email notification
        SendFolderShareNotification::dispatch($share, $shareUrl);

        return back()->with('success', __('common.folder_shared_successfully'));
    }
}
