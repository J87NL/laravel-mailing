<?php

declare(strict_types=1);

namespace J87NL\Mailing\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use J87NL\Mailing\Enums\CampaignStatus;

/**
 * @property int $id
 * @property int $list_id
 * @property string $subject
 * @property string|null $preheader
 * @property string $body_html
 * @property string $body_text
 * @property CampaignStatus $status
 * @property Carbon|null $scheduled_at
 * @property Carbon|null $started_at
 * @property Carbon|null $finished_at
 * @property Carbon|null $attachments_pruned_at
 * @property class-string|null $attachment_resolver
 * @property array<string, mixed>|null $attachment_resolver_context
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read MailingList $mailingList
 * @property-read Collection<int, CampaignAttachment> $attachments
 */
class Campaign extends Model
{
    protected $table = 'mailing_campaigns';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'list_id',
        'subject',
        'preheader',
        'body_html',
        'body_text',
        'created_by',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'draft',
    ];

    protected static function booted(): void
    {
        static::deleting(function (Campaign $campaign): void {
            $campaign->attachments()
                ->get()
                ->each(fn (CampaignAttachment $attachment) => $attachment->delete());
        });
    }

    /**
     * @return BelongsTo<MailingList, $this>
     */
    public function mailingList(): BelongsTo
    {
        return $this->belongsTo(MailingList::class, 'list_id');
    }

    /**
     * @return HasMany<Send, $this>
     */
    public function sends(): HasMany
    {
        return $this->hasMany(Send::class);
    }

    /**
     * @return HasMany<CampaignAttachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(CampaignAttachment::class)->orderBy('id');
    }

    public function allowsRetry(): bool
    {
        return $this->status->allowsRetry() && is_null($this->attachments_pruned_at);
    }

    public function usesRecipientAttachments(): bool
    {
        return ! is_null($this->attachment_resolver) && $this->attachment_resolver !== '';
    }

    public function isEditable(): bool
    {
        return $this->status === CampaignStatus::Draft;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => CampaignStatus::class,
            'scheduled_at' => 'datetime',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'attachments_pruned_at' => 'datetime',
            'attachment_resolver_context' => 'array',
            'created_by' => 'integer',
        ];
    }
}
