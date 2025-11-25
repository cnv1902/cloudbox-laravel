<?php

namespace App\Jobs;

use App\Models\FolderShare;
use App\Models\Folder;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class SendFolderShareNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $timeout = 60;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public FolderShare $folderShare,
        public string $shareUrl
    ) {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            $folderShare = $this->folderShare->load(['folder', 'sharedBy', 'sharedWith']);
            
            if (!$folderShare->folder || !$folderShare->sharedBy || !$folderShare->sharedWith) {
                Log::warning('SendFolderShareNotification: Missing required data', [
                    'folder_share_id' => $this->folderShare->id,
                ]);
                return;
            }

            $folder = $folderShare->folder;
            $sharedBy = $folderShare->sharedBy;
            $sharedWith = $folderShare->sharedWith;

            // Send email notification
            Mail::send('emails.folder-shared', [
                'folder' => $folder,
                'sharedBy' => $sharedBy,
                'sharedWith' => $sharedWith,
                'shareUrl' => $this->shareUrl,
                'expiresAt' => $folderShare->expires_at,
            ], function ($message) use ($sharedWith, $sharedBy, $folder) {
                $message->to($sharedWith->email, $sharedWith->name)
                    ->subject($sharedBy->name . ' đã chia sẻ thư mục với bạn: ' . $folder->name);
            });

            Log::info('SendFolderShareNotification: Email sent successfully', [
                'folder_share_id' => $this->folderShare->id,
                'recipient' => $sharedWith->email,
            ]);
        } catch (\Exception $e) {
            Log::error('SendFolderShareNotification: Failed to send email', [
                'folder_share_id' => $this->folderShare->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('SendFolderShareNotification: Job failed after all retries', [
            'folder_share_id' => $this->folderShare->id,
            'error' => $exception->getMessage(),
        ]);
    }
}

