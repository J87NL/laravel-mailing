<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mailing_campaigns', function (Blueprint $table): void {
            $table->string('attachment_resolver')->nullable()->after('attachments_pruned_at');
            $table->json('attachment_resolver_context')->nullable()->after('attachment_resolver');
        });
    }

    public function down(): void
    {
        Schema::table('mailing_campaigns', function (Blueprint $table): void {
            $table->dropColumn([
                'attachment_resolver',
                'attachment_resolver_context',
            ]);
        });
    }
};
