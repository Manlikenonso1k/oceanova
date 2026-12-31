<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One email address could only ever book once.
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropUnique('bookings_email_unique');
        });
        Schema::table('bookings', function (Blueprint $table) {
            $table->index('email');
            $table->index(['booking_date', 'table_label']);
        });

        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('phone', 50)->nullable();
            $table->string('subject')->nullable();
            $table->text('message');
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_messages');
        // The unique email index is not restored: repeat guests would break it.
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex(['email']);
            $table->dropIndex(['booking_date', 'table_label']);
        });
    }
};
