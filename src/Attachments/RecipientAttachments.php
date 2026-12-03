<?php

declare(strict_types=1);

namespace J87NL\Mailing\Attachments;

use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Support\Str;
use InvalidArgumentException;
use J87NL\Mailing\Contracts\RecipientAttachmentResolver;
use J87NL\Mailing\Models\Campaign;

class RecipientAttachments
{
    /**
     * @param  array<string, mixed>  $context
     */
    public function use(Campaign $campaign, string $resolver, array $context = []): void
    {
        if (! is_subclass_of($resolver, RecipientAttachmentResolver::class)) {
            throw new InvalidArgumentException(sprintf('%s does not implement %s.', $resolver, RecipientAttachmentResolver::class));
        }

        $campaign->forceFill([
            'attachment_resolver' => $resolver,
            'attachment_resolver_context' => $context,
        ])->save();
    }

    public function resolvable(Campaign $campaign): bool
    {
        return $campaign->usesRecipientAttachments() && is_subclass_of((string) $campaign->attachment_resolver, RecipientAttachmentResolver::class);
    }

    /**
     * @return list<Attachment>
     */
    public function for(Campaign $campaign, ?string $email): array
    {
        if (! $campaign->usesRecipientAttachments()) {
            return [];
        }

        $resolver = app((string) $campaign->attachment_resolver);

        if (! $resolver instanceof RecipientAttachmentResolver) {
            throw new InvalidArgumentException(sprintf('%s does not implement %s.', $campaign->attachment_resolver, RecipientAttachmentResolver::class));
        }

        return array_values($resolver->attachments($campaign, is_null($email) ? null : Str::lower(trim($email))));
    }
}
