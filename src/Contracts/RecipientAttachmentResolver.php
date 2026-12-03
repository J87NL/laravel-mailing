<?php

declare(strict_types=1);

namespace J87NL\Mailing\Contracts;

use Illuminate\Mail\Mailables\Attachment;
use J87NL\Mailing\Models\Campaign;

interface RecipientAttachmentResolver
{
    /**
     * @return list<Attachment>
     */
    public function attachments(Campaign $campaign, ?string $email): array;
}
