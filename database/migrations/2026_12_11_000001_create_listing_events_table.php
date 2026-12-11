<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Buyer engagement with listings, for the seller reports: product page views and
 * wishlist / cart additions. Only new events are recorded; nothing is backfilled, so
 * figures start on the day this table was created.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('listing_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            // Who caused the event, when signed in. Guests are only known by a hashed session id.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20);
            $table->string('visitor', 64)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['listing_id', 'type', 'created_at']);
            $table->index(['type', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('listing_events');
    }
};
