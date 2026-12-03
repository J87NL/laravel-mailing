<?php

declare(strict_types=1);

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use J87NL\Mailing\Actions\StartCampaign;
use J87NL\Mailing\Attachments\CampaignAttachments;
use J87NL\Mailing\Attachments\RecipientAttachments;
use J87NL\Mailing\Enums\SendStatus;
use J87NL\Mailing\MailingPermission;
use J87NL\Mailing\Models\Campaign;
use J87NL\Mailing\Models\Send;
use J87NL\Mailing\Preflight\PreflightCheck;
use J87NL\Mailing\Preflight\PreflightItem;
use J87NL\Mailing\Tests\Fakes\FakeRecipientAttachmentResolver;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Part\DataPart;

/**
 * @return array<string, string>
 */
function attachmentBodies(Email $message): array
{
    return collect($message->getAttachments())
        ->mapWithKeys(fn (DataPart $part): array => [
            (string) $part->getFilename() => $part->getBody(),
        ])
        ->all();
}

beforeEach(function (): void {
    Storage::fake('local');

    Http::fake([
        '*' => Http::response('', 200),
    ]);

    $this->list = makeList();
    makeSubscription($this->list, 'lid@example.org');
    makeSubscription($this->list, 'bestuur@example.org');
});

test('every recipient gets the attachment the resolver makes for their address', function (): void {
    $campaign = makeCampaign($this->list);
    app(RecipientAttachments::class)->use($campaign, FakeRecipientAttachmentResolver::class, [
        'month' => '2026-12',
    ]);

    app(StartCampaign::class)->handle($campaign->fresh());
    runDispatcher();

    $bodies = sentMessages()
        ->map(fn ($sent): array => attachmentBodies($sent->getOriginalMessage()))
        ->all();

    expect($bodies)->toEqualCanonicalizing([
        ['list-2026-12.txt' => '2026-12 for lid@example.org'],
        ['list-2026-12.txt' => '2026-12 for bestuur@example.org'],
    ])
        ->and(Send::query()->where('status', SendStatus::HandedOver)->count())->toBe(2);
});

test('the resolved attachments come on top of the stored ones and nothing is stored per recipient', function (): void {
    $campaign = makeCampaign($this->list);
    app(CampaignAttachments::class)->store($campaign, UploadedFile::fake()->create('flyer.pdf', 100, 'application/pdf'), false);
    app(RecipientAttachments::class)->use($campaign, FakeRecipientAttachmentResolver::class, [
        'month' => '2027-01',
    ]);

    app(StartCampaign::class)->handle($campaign->fresh());
    runDispatcher();

    expect(array_keys(attachmentBodies(sentMessages()->first()->getOriginalMessage())))->toBe(['flyer.pdf', 'list-2027-01.txt'])
        ->and($campaign->attachments()->count())->toBe(1);
});

test('a campaign without a resolver sends exactly as before', function (): void {
    $campaign = makeCampaign($this->list);

    app(StartCampaign::class)->handle($campaign);
    runDispatcher();

    expect(sentMessages())->toHaveCount(2)
        ->and(sentMessages()->first()->getOriginalMessage()->getAttachments())->toBe([]);
});

test('only a class that implements the contract can be used', function (): void {
    $campaign = makeCampaign($this->list);

    expect(fn () => app(RecipientAttachments::class)->use($campaign, stdClass::class))->toThrow(InvalidArgumentException::class)
        ->and($campaign->fresh()->attachment_resolver)->toBeNull();
});

test('the pre-flight check says the attachments are made per recipient and turns red when the class is gone', function (): void {
    $campaign = makeCampaign($this->list);
    app(RecipientAttachments::class)->use($campaign, FakeRecipientAttachmentResolver::class);

    $items = collect(app(PreflightCheck::class)->run($campaign->fresh()))->keyBy('key');

    expect($items['recipient_attachments']->status)->toBe(PreflightItem::OK)
        ->and($items['spam_score']->status)->toBe(PreflightItem::OK);

    Campaign::query()->whereKey($campaign->id)->update(['attachment_resolver' => 'App\\Gone\\Resolver']);

    $items = collect(app(PreflightCheck::class)->run($campaign->fresh()))->keyBy('key');

    expect($items['recipient_attachments']->status)->toBe(PreflightItem::ERROR)
        ->and($items['spam_score']->status)->toBe(PreflightItem::WARNING);
});

test('a resolver that fails for the pre-flight version makes the spam score a warning instead of breaking the page', function (): void {
    $campaign = makeCampaign($this->list);
    app(RecipientAttachments::class)->use($campaign, FakeRecipientAttachmentResolver::class);
    $this->app->bind(FakeRecipientAttachmentResolver::class, fn () => new class extends FakeRecipientAttachmentResolver
    {
        public function attachments(Campaign $campaign, ?string $email): array
        {
            throw new RuntimeException('No address');
        }
    });

    $items = collect(app(PreflightCheck::class)->run($campaign->fresh()))->keyBy('key');

    expect($items['spam_score']->status)->toBe(PreflightItem::WARNING);
});

test('a test address in capitals gets the attachment of the lowercased address', function (): void {
    $campaign = makeCampaign($this->list);
    app(RecipientAttachments::class)->use($campaign, FakeRecipientAttachmentResolver::class, [
        'month' => '2026-12',
    ]);

    $this->actingWithPermissions([
        MailingPermission::CampaignsEdit->value,
        MailingPermission::CampaignsSend->value,
    ]);

    $this->post(route('mailing.campaigns.test', $campaign), [
        'recipients' => 'Huurder@Example.org',
    ])->assertSessionHasNoErrors();

    expect(attachmentBodies(sentMessages()->sole()->getOriginalMessage()))->toBe([
        'list-2026-12.txt' => '2026-12 for huurder@example.org',
    ]);
});
