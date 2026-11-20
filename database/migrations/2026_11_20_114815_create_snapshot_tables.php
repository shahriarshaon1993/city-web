<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * DM-SNAP / SEO-REN-05: one pre-rendered body per public address. `props_hash` is what makes it safe
     * to serve (the gateway compares it with the hash of the page being asked for), `asset_version` ties it
     * to a build. `snapshot_misses` (SEO-REN-06) counts the addresses that were asked for without a
     * matching snapshot, so the admin can list the last 24 hours and press "Render now".
     */
    public function up(): void
    {
        Schema::create('ssr_snapshots', function (Blueprint $table) {
            $table->id();
            $table->char('url_hash', 64)->unique();
            $table->string('url', 500);
            $table->char('props_hash', 64);
            $table->string('asset_version', 64);
            $table->mediumText('body');
            $table->timestamp('rendered_at');

            $table->index('rendered_at');
        });

        Schema::create('snapshot_misses', function (Blueprint $table) {
            $table->id();
            $table->char('url_hash', 64)->unique();
            $table->string('url', 500);
            $table->unsignedInteger('misses')->default(1);
            $table->timestamp('first_missed_at');
            $table->timestamp('last_missed_at');

            $table->index('last_missed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('snapshot_misses');
        Schema::dropIfExists('ssr_snapshots');
    }
};
