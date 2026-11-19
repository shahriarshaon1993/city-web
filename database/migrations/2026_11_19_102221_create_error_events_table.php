<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * SEO-ANA-006 / ADM-SCR-19: one row per distinct error (server exception or browser error),
     * counted, so the admin "Errors" view can list the last 200 grouped by message without
     * reading log files. `fingerprint` is the grouping key. Rows older than 30 days (and any
     * beyond the newest 200) are removed by `errors:purge`.
     */
    public function up(): void
    {
        Schema::create('error_events', function (Blueprint $table) {
            $table->id();
            $table->char('fingerprint', 40)->unique();
            $table->string('channel', 10);
            $table->string('source', 60);
            $table->string('message', 500);
            $table->string('exception', 190)->nullable();
            $table->string('location', 255)->nullable();
            $table->string('url', 500)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->text('trace')->nullable();
            $table->unsignedInteger('occurrences')->default(1);
            $table->timestamp('first_seen_at');
            $table->timestamp('last_seen_at');

            $table->index('last_seen_at');
            $table->index(['channel', 'last_seen_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('error_events');
    }
};
