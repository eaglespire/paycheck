<?php

namespace App\Services\Statements;

use App\Enums\AuditEvent;
use App\Enums\UploadStatus;
use App\Enums\UploadType;
use App\Jobs\ReadBankStatement;
use App\Models\BankAccount;
use App\Models\Business;
use App\Models\Upload;
use App\Models\User;
use App\Services\Activity\RecordActivity;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Store a bank statement PDF and queue it to be read.
 *
 * The file goes on the private disk, never anywhere public. Reading takes
 * up to a few minutes, so it happens in the background.
 */
class UploadStatement
{
    /** Private: statements are only ever served through the app. */
    private const string Disk = 'local';

    public function __construct(private RecordActivity $recordActivity) {}

    public function handle(Business $business, User $uploader, BankAccount $bankAccount, UploadedFile $file): Upload
    {
        $path = $file->storeAs("statements/{$business->ulid}", Str::lower((string) Str::ulid()).'.pdf', self::Disk);
        if ($path === false) {
            throw new RuntimeException('The statement could not be saved.');
        }

        try {
            $upload = DB::transaction(function () use ($business, $uploader, $bankAccount, $file, $path): Upload {
                $upload = $business->uploads()->create([
                    'bank_account_id' => $bankAccount->id,
                    'uploaded_by_id' => $uploader->id,
                    'type' => UploadType::BankStatement,
                    'status' => UploadStatus::Pending,
                    'disk' => self::Disk,
                    'path' => $path,
                    'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
                    'mime_type' => 'application/pdf',
                    'size_bytes' => $file->getSize(),
                    'sha256' => hash_file('sha256', $file->getRealPath()),
                ]);

                $this->recordActivity->handle(AuditEvent::StatementUploaded, $business, $upload, [
                    'account' => $bankAccount->auditLabel(),
                ], $uploader);

                return $upload;
            });
        } catch (\Throwable $exception) {
            Storage::disk(self::Disk)->delete($path);

            throw $exception;
        }

        ReadBankStatement::dispatch($upload);

        return $upload;
    }
}
