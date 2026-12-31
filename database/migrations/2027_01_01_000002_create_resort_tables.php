<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Columns shared by room and tent bookings. ends_on is the free day after the last one. */
    private function bookingColumns(Blueprint $table): void
    {
        $table->string('reference', 40)->unique();
        $table->string('guest_name');
        $table->string('guest_email')->nullable()->index();
        $table->string('guest_phone', 50)->nullable();
        $table->unsignedInteger('guests')->default(1);
        $table->date('starts_on');
        $table->date('ends_on');
        // pending | pending_payment | confirmed | review | rejected | cancelled | expired
        $table->string('status', 20)->default('pending')->index();
        // unpaid | paid | review | refunded
        $table->string('payment_status', 20)->default('unpaid');
        $table->timestamp('hold_expires_at')->nullable();
        // The price agreed at booking time. Later price changes never touch it.
        $table->json('lines')->nullable();
        $table->unsignedBigInteger('subtotal_kobo')->default(0);
        $table->unsignedBigInteger('discount_kobo')->default(0);
        $table->string('discount_label')->nullable();
        $table->unsignedBigInteger('total_kobo')->default(0);
        $table->foreignId('membership_id')->nullable()->constrained()->nullOnDelete();
        $table->foreignId('quote_id')->nullable()->constrained()->nullOnDelete();
        $table->string('source', 20)->default('website');
        $table->text('notes')->nullable();
        $table->text('staff_remark')->nullable();
        $table->text('rejection_reason')->nullable();
        $table->timestamps();
        $table->index(['starts_on', 'ends_on']);
    }

    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('room_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('price_kobo')->nullable();
            $table->unsignedSmallInteger('capacity')->default(2);
            $table->json('features')->nullable();
            $table->string('image')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_type_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['room_type_id', 'name']);
        });

        Schema::create('space_areas', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('spaces', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('price_kobo')->nullable();
            $table->unsignedInteger('capacity')->nullable();
            $table->string('image')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('space_space_area', function (Blueprint $table) {
            $table->foreignId('space_id')->constrained()->cascadeOnDelete();
            $table->foreignId('space_area_id')->constrained()->cascadeOnDelete();
            $table->primary(['space_id', 'space_area_id']);
        });

        Schema::create('food_packages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('price_kobo');
            $table->unsignedTinyInteger('meal_options')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('membership_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            // Null means "not on sale online yet".
            $table->unsignedBigInteger('price_kobo')->nullable();
            $table->unsignedSmallInteger('valid_days')->default(30);
            // Null means unlimited.
            $table->unsignedSmallInteger('monthly_visits')->nullable();
            $table->unsignedTinyInteger('food_discount')->default(0);
            $table->unsignedTinyInteger('room_discount')->default(0);
            $table->unsignedTinyInteger('tent_discount')->default(0);
            // 100 means members on this plan swim free.
            $table->unsignedTinyInteger('swim_discount')->default(0);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('memberships', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();
            $table->foreignId('membership_plan_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('email')->index();
            $table->string('phone', 50);
            $table->text('address')->nullable();
            $table->string('next_of_kin_name')->nullable();
            $table->string('next_of_kin_phone', 50)->nullable();
            // Health notes are encrypted by the model and need consent.
            $table->text('allergies')->nullable();
            $table->text('genotype')->nullable();
            $table->text('health_notes')->nullable();
            $table->timestamp('health_consent_at')->nullable();
            // pending | active | suspended
            $table->string('status', 20)->default('pending')->index();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->string('card_uid', 40)->nullable()->unique();
            $table->timestamp('card_linked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('gate_devices', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('token_hash', 64)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });

        Schema::create('membership_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('membership_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('gate_device_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind', 20)->default('entrance');
            $table->boolean('allowed');
            $table->string('reason')->nullable();
            // Lagos calendar date: one entrance visit is counted per day.
            $table->date('visited_on');
            $table->timestamps();
            $table->index(['membership_id', 'visited_on', 'kind', 'allowed']);
        });

        Schema::create('group_enquiries', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 40)->unique();
            $table->string('contact_name');
            $table->string('email');
            $table->string('phone', 50);
            $table->string('organisation')->nullable();
            $table->string('event_type', 40);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->unsignedInteger('people');
            $table->unsignedTinyInteger('people_per_room')->nullable();
            $table->json('rooms')->nullable();
            $table->foreignId('space_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('food_package_id')->nullable()->constrained()->nullOnDelete();
            $table->text('allergies')->nullable();
            $table->text('notes')->nullable();
            // new | quoted | booked | closed
            $table->string('status', 20)->default('new')->index();
            $table->timestamps();
        });

        Schema::create('quotes', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 40)->unique();
            $table->foreignId('group_enquiry_id')->constrained()->cascadeOnDelete();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->json('rooms')->nullable();
            $table->foreignId('space_id')->nullable()->constrained()->nullOnDelete();
            $table->json('lines');
            $table->unsignedBigInteger('discount_kobo')->default(0);
            $table->unsignedBigInteger('total_kobo')->default(0);
            $table->date('valid_until');
            $table->text('message')->nullable();
            // draft | sent | paid | review | cancelled
            $table->string('status', 20)->default('draft')->index();
            $table->string('next_of_kin')->nullable();
            $table->text('address')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('room_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_type_id')->constrained()->restrictOnDelete();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $this->bookingColumns($table);
        });

        Schema::create('space_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('space_id')->constrained()->restrictOnDelete();
            $table->foreignId('food_package_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event_type', 40)->nullable();
            $this->bookingColumns($table);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 60)->unique();
            $table->string('provider', 20);
            $table->morphs('payable');
            $table->unsignedBigInteger('amount_kobo');
            // initiated | processing | success | failed | review
            $table->string('status', 20)->default('initiated')->index();
            $table->string('note')->nullable();
            $table->timestamp('paid_at')->nullable();
            // Set once the booking behind a paid payment has been dealt with.
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
        });

        Schema::create('promotions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 40)->nullable()->unique();
            $table->unsignedTinyInteger('percent');
            // rooms | tents | food | all
            $table->string('applies_to', 10)->default('all');
            // When the offer can be used, and optionally which stay dates it covers.
            $table->date('starts_on');
            $table->date('ends_on');
            $table->date('stay_from')->nullable();
            $table->date('stay_to')->nullable();
            $table->boolean('show_on_site')->default(false);
            $table->boolean('email_to_subscribers')->default(false);
            $table->timestamp('emailed_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('membership_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('discount_percent')->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('membership_id');
            $table->dropColumn(['discount_percent', 'discount_amount']);
        });

        foreach (['promotions', 'payments', 'space_bookings', 'room_bookings', 'quotes', 'group_enquiries', 'membership_visits',
            'gate_devices', 'memberships', 'membership_plans', 'food_packages', 'space_space_area', 'spaces', 'space_areas',
            'rooms', 'room_types', 'settings'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
