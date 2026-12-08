<?php

namespace App\Enums;

/**
 * Where an uploaded file is in the reading process.
 */
enum UploadStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case NeedsReview = 'needs_review';
    case Completed = 'completed';
    case Failed = 'failed';

    /**
     * Get the label shown to users.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => __('Waiting'),
            self::Processing => __('Reading'),
            self::NeedsReview => __('Needs review'),
            self::Completed => __('Done'),
            self::Failed => __('Failed'),
        };
    }
}
