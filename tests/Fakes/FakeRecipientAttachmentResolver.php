<?php

declare(strict_types=1);

namespace J87NL\Mailing\Tests\Fakes;

use Illuminate\Mail\Mailables\Attachment;
use J87NL\Mailing\Contracts\RecipientAttachmentResolver;
use J87NL\Mailing\Models\Campaign;

class FakeRecipientAttachmentResolver implements RecipientAttachmentResolver
{
    public function attachments(Campaign $campaign, ?string $email): array
    {
        $month = (string) ($campaign->attachment_resolver_context['month'] ?? '');
        $owner = $email ?? 'preview';

        return [
            Attachment::fromData(fn (): string => sprintf('%s for %s', $month, $owner), sprintf('list-%s.txt', $month))
                ->withMime('text/plain'),
        ];
    }
}
