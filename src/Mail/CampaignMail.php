<?php

declare(strict_types=1);

namespace J87NL\Mailing\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Support\Str;
use J87NL\Mailing\Attachments\CampaignAttachments;
use J87NL\Mailing\Attachments\MissingAttachmentFile;
use J87NL\Mailing\Attachments\RecipientAttachments;
use J87NL\Mailing\Contracts\HtmlSanitizer;
use J87NL\Mailing\Html\EmailStyler;
use J87NL\Mailing\Models\Campaign;
use J87NL\Mailing\Models\CampaignAttachment;
use J87NL\Mailing\Models\Subscription;
use J87NL\Mailing\Senders\ListSender;
use J87NL\Mailing\Support\MailingTime;

class CampaignMail extends Mailable
{
    public function __construct(
        public readonly Campaign $campaign,
        public readonly ?Subscription $subscription = null,
        public readonly ?string $messageId = null,
        public readonly ?string $recipient = null,
    ) {}

    public function envelope(): Envelope
    {
        $list = $this->campaign->mailingList;
        $replyTo = is_null($list->reply_to) || $list->reply_to === '' ? [] : [
            new Address($list->reply_to),
        ];

        return new Envelope(
            from: app(ListSender::class)->for($list)->address(),
            replyTo: $replyTo,
            subject: $this->campaign->subject,
        );
    }

    public function headers(): Headers
    {
        $headers = app(ListHeaders::class);

        return new Headers(
            messageId: is_null($this->messageId) ? sprintf('preview.%s@%s', Str::lower(Str::random(16)), $headers->domain()) : trim($this->messageId, '<>'),
            text: is_null($this->subscription) ? $headers->forPreview($this->campaign->mailingList) : $headers->for($this->subscription),
        );
    }

    public function content(): Content
    {
        $list = $this->campaign->mailingList;
        $headers = app(ListHeaders::class);
        $unsubscribeUrl = is_null($this->subscription) ? $headers->previewUnsubscribeUrl() : $headers->unsubscribeUrl($this->subscription);
        $attachments = app(CampaignAttachments::class);
        $until = $attachments->linkExpiry();

        return new Content(
            view: 'mailing::mail.campaign',
            text: 'mailing::mail.campaign-text',
            with: [
                'subject' => $this->campaign->subject,
                'preheader' => (string) $this->campaign->preheader,
                'bodyHtml' => app(EmailStyler::class)->inline(app(HtmlSanitizer::class)->sanitize($this->campaign->body_html)),
                'bodyText' => $this->campaign->body_text,
                'listName' => $list->name,
                'senderName' => app(ListSender::class)->for($list)->label(),
                'unsubscribeUrl' => $unsubscribeUrl,
                'downloads' => $this->campaign->attachments
                    ->filter(fn (CampaignAttachment $attachment): bool => $attachment->as_link)
                    ->map(fn (CampaignAttachment $attachment): array => [
                        'name' => $attachment->name,
                        'size' => CampaignAttachments::size($attachment->size),
                        'url' => $attachments->downloadUrl($attachment, $until),
                    ])
                    ->values()
                    ->all(),
                'downloadsUntil' => (string) MailingTime::format($until, 'D MMMM YYYY'),
            ],
        );
    }

    /**
     * @return list<Attachment>
     */
    public function attachments(): array
    {
        $attachments = app(CampaignAttachments::class);

        $stored = $this->campaign->attachments
            ->reject(fn (CampaignAttachment $attachment): bool => $attachment->as_link)
            ->map(function (CampaignAttachment $attachment) use ($attachments): Attachment {
                if (! $attachments->exists($attachment)) {
                    throw MissingAttachmentFile::for($attachment);
                }

                return Attachment::fromStorageDisk($attachment->disk, $attachment->path)
                    ->as($attachment->name)
                    ->withMime($attachment->mime_type);
            })
            ->values()
            ->all();

        return [
            ...$stored,
            ...app(RecipientAttachments::class)->for($this->campaign, $this->recipient ?? $this->subscription?->subscriber->email),
        ];
    }
}
