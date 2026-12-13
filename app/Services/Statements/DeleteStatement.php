<?php

namespace App\Services\Statements;

use App\Enums\AuditEvent;
use App\Models\Upload;
use App\Models\User;
use App\Services\Activity\RecordActivity;
use App\Services\Transfers\UnpairTransfers;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Delete an uploaded statement and the rows read from it.
 *
 * The rows and the upload are soft deleted, so the activity log can still
 * point at them, but the PDF itself is removed from storage. Rows paired with
 * a transfer on another account's statement are unpaired first.
 */
class DeleteStatement
{
    public function __construct(
        private UnpairTransfers $unpairTransfers,
        private RecordActivity $recordActivity,
    ) {}

    public function handle(Upload $upload, User $actor): void
    {
        DB::transaction(function () use ($upload, $actor): void {
            $this->unpairTransfers->handle($upload->transactions()->get());
            $upload->transactions()->delete();
            $upload->delete();

            $this->recordActivity->handle(AuditEvent::StatementDeleted, $upload->business, $upload, [
                'account' => $upload->bankAccount?->auditLabel() ?? '',
            ], $actor);
        });

        Storage::disk($upload->disk)->delete($upload->path);
    }
}
