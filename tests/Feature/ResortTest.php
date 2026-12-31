<?php

namespace Tests\Feature;

use App\Models\GateDevice;
use App\Models\GroupEnquiry;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\MembershipVisit;
use App\Models\Payment;
use App\Models\Promotion;
use App\Models\Quote;
use App\Models\RoomBooking;
use App\Models\RoomType;
use App\Models\Setting;
use App\Models\Space;
use App\Models\SpaceBooking;
use App\Models\User;
use App\Services\AvailabilityService;
use App\Services\BookingWorkflowService;
use App\Services\GateService;
use App\Services\MemberDiscountService;
use App\Services\PaymentGatewayService;
use App\Services\PricingService;
use App\Support\LagosClock;
use Database\Seeders\ResortSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ResortTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-03-01 09:00:00');
        $this->seed(ResortSeeder::class);
        Mail::fake();
        Http::preventStrayRequests();
        config(['services.tgipay.integration_key' => 'test-key', 'services.paystack.secret_key' => 'sk_test_x']);
    }

    /** What TGI says when asked about any payment. */
    private function tgi(string $status = 'success', ?int $naira = null, ?string $reference = null): void
    {
        // Http::fake keeps the first match, so start again each time.
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake([
            '*/payment/initiate' => Http::response(['body' => ['data' => ['url' => 'https://checkout.test/pay']]]),
            '*/payment/status/*' => fn ($r) => Http::response(['status' => 'success', 'data' => array_filter([
                'status' => $status, 'amount' => $naira, 'transactionReference' => $reference ?? basename($r->url())])]),
        ]);
    }

    private function roomForm(array $over = []): array
    {
        return [...['room' => 'one-bedroom-flat', 'starts_on' => '2027-03-10', 'ends_on' => '2027-03-12', 'guests' => 2,
            'guest_name' => 'Ada Test', 'guest_email' => 'ada@example.com', 'guest_phone' => '0800'], ...$over];
    }

    private function tentForm(array $over = []): array
    {
        return [...['space' => 'restaurant-tent', 'starts_on' => '2027-03-10', 'guests' => 100, 'event_type' => 'party',
            'guest_name' => 'Ada Test', 'guest_email' => 'ada@example.com', 'guest_phone' => '0800'], ...$over];
    }

    private function member(string $plan = 'classic', array $over = []): Membership
    {
        return Membership::create([...['number' => Membership::newNumber(), 'membership_plan_id' => MembershipPlan::where('slug', $plan)->value('id'), 'name' => 'Mem Ber',
            'email' => 'mem@example.com', 'phone' => '1', 'status' => 'active', 'starts_on' => '2027-02-20', 'ends_on' => '2027-03-21', 'card_uid' => '04A31F22'], ...$over])->load('plan');
    }

    public function test_a_room_is_held_paid_and_confirmed_once(): void
    {
        $this->tgi();
        $this->post('/rooms', $this->roomForm())->assertRedirect('https://checkout.test/pay');

        $booking = RoomBooking::sole();
        $this->assertSame('pending_payment', $booking->status);
        $this->assertSame(21850000, $booking->total_kobo);
        // TGI takes naira.
        Http::assertSent(fn ($r) => ! str_contains($r->url(), 'initiate') || $r['amount'] == 218500);

        $ref = Payment::sole()->reference;
        $this->get('/payments/tgi/callback?ref='.$ref)->assertRedirect(BookingWorkflowService::bookingUrl($booking));
        $this->post('/webhooks/tgi', ['ref' => $ref])->assertOk();

        $this->assertSame('confirmed', $booking->refresh()->status);
        $this->assertSame('paid', $booking->payment_status);
        Mail::assertSentCount(2); // one to the guest, one to staff, despite two calls
    }

    public function test_the_outer_success_flag_never_confirms(): void
    {
        $this->tgi('pending');
        $this->post('/rooms', $this->roomForm());
        $this->post('/webhooks/tgi', ['ref' => Payment::sole()->reference]);
        $this->assertSame('pending_payment', RoomBooking::sole()->status);
        $this->assertSame('processing', Payment::sole()->status);
    }

    public function test_a_wrong_amount_or_reference_goes_to_review(): void
    {
        $this->tgi('success', 5);
        $this->post('/rooms', $this->roomForm());
        $this->post('/webhooks/tgi', ['ref' => Payment::sole()->reference]);
        $this->assertSame('review', RoomBooking::sole()->status);

        $this->tgi('success', null, 'SOMEONE-ELSE');
        $this->post('/rooms', $this->roomForm());
        $last = Payment::latest('id')->first();
        $this->post('/webhooks/tgi', ['ref' => $last->reference]);
        $this->assertSame('review', $last->refresh()->status);
    }

    public function test_the_last_room_is_sold_once_and_checkout_day_is_free(): void
    {
        $this->tgi();
        $this->post('/rooms', $this->roomForm());
        $this->post('/rooms', $this->roomForm());
        $this->post('/rooms', $this->roomForm())->assertSessionHasErrors('starts_on');
        $this->assertSame(2, RoomBooking::count());
        $this->assertSame(2, RoomBooking::distinct()->count('room_id'));

        $this->post('/rooms', $this->roomForm(['starts_on' => '2027-03-12', 'ends_on' => '2027-03-13']))->assertSessionHasNoErrors();
    }

    public function test_an_expired_hold_frees_the_dates_and_a_late_payment_alerts_staff(): void
    {
        $this->tgi();
        $this->post('/tents', $this->tentForm());
        $late = Payment::sole();
        $this->travel(30)->minutes();
        $this->artisan('bookings:expire-holds');
        $this->assertSame('expired', SpaceBooking::first()->status);

        $this->post('/tents', $this->tentForm())->assertSessionHasNoErrors();
        $this->post('/webhooks/tgi', ['ref' => $late->reference]);
        $this->assertSame('success', $late->refresh()->status);
        $this->assertSame('review', SpaceBooking::first()->status);
        $this->assertSame('paid', SpaceBooking::first()->payment_status);
    }

    public function test_tents_that_share_an_area_block_each_other(): void
    {
        $this->tgi();
        $this->post('/tents', $this->tentForm());
        $free = fn (string $slug) => app(AvailabilityService::class)->spaceIsFree(Space::where('slug', $slug)->first(), '2027-03-10', '2027-03-11');

        $this->assertFalse($free('restaurant-tent'));
        $this->assertTrue($free('lounge-tent'));
        $this->assertFalse($free('both-tents'));
        $this->assertFalse($free('both-tents-and-beachfront'));
        $this->post('/tents', $this->tentForm(['space' => 'lounge-tent', 'guests' => 501]))->assertSessionHasErrors('guests');
    }

    public function test_every_tier_gets_twenty_percent_off_every_tent(): void
    {
        foreach (MembershipPlan::all() as $plan) {
            $member = $this->member($plan->slug, ['card_uid' => null]);
            foreach (Space::all() as $space) {
                $price = app(PricingService::class)->space($space, '2027-03-10', '2027-03-11', member: $member);
                $this->assertSame((int) ($space->price_kobo * 0.8), $price['total_kobo']);
            }
        }
    }

    public function test_the_member_discount_needs_the_right_email_and_an_active_membership(): void
    {
        $this->tgi();
        $member = $this->member();
        $this->post('/tents', $this->tentForm(['member_number' => $member->number]))->assertSessionHasErrors('member_number');
        $this->post('/tents', $this->tentForm(['member_number' => $member->number, 'guest_email' => 'MEM@example.com']));
        $this->assertSame(60000000, SpaceBooking::sole()->total_kobo);

        $this->travelTo('2027-03-22 12:00:00');
        $this->assertNull(Membership::findValid($member->number));
    }

    public function test_only_the_best_discount_is_used(): void
    {
        Promotion::create(['name' => 'Easter', 'code' => 'egg', 'percent' => 10, 'applies_to' => 'all', 'starts_on' => '2027-02-01', 'ends_on' => '2027-04-01']);
        $pricing = app(PricingService::class);
        $member = $this->member();
        $this->assertSame(60000000, $pricing->space(Space::where('slug', 'restaurant-tent')->first(), '2027-03-10', '2027-03-11', member: $member, code: 'EGG')['total_kobo']);
        $room = $pricing->room(RoomType::where('slug', 'single-room')->first(), '2027-03-10', '2027-03-11', $member, 'EGG');
        $this->assertSame(402500, $room['discount_kobo']);
        $this->post('/rooms', $this->roomForm(['promo_code' => 'WRONG']))->assertSessionHasErrors('promo_code');
    }

    public function test_without_a_key_bookings_become_requests(): void
    {
        config(['services.tgipay.integration_key' => null]);
        $this->post('/rooms', $this->roomForm())->assertRedirect(BookingWorkflowService::bookingUrl($b = RoomBooking::sole()));
        $this->assertSame('pending', $b->status);
        $this->assertSame(0, Payment::count());
        app(BookingWorkflowService::class)->confirm($b);
        $this->assertSame('confirmed', $b->refresh()->status);
    }

    public function test_paystack_webhooks_need_a_valid_signature(): void
    {
        $this->postJson('/webhooks/paystack', ['event' => 'charge.success'])->assertStatus(401);
        $body = json_encode(['event' => 'charge.success', 'data' => ['reference' => 'nope']]);
        $this->call('POST', '/webhooks/paystack', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_PAYSTACK_SIGNATURE' => hash_hmac('sha512', $body, 'sk_test_x')], $body)->assertOk();
    }

    public function test_buying_and_renewing_a_membership_uses_the_tiers_own_period(): void
    {
        $this->tgi();
        MembershipPlan::where('slug', 'classic')->update(['valid_days' => 45]);
        $this->post('/membership', ['plan' => 'gold', 'name' => 'A', 'email' => 'a@example.com', 'phone' => '1'])->assertSessionHasErrors('plan');
        $this->post('/membership', ['plan' => 'classic', 'name' => 'A', 'email' => 'a@example.com', 'phone' => '1', 'allergies' => 'nuts'])->assertSessionHasErrors('health_consent');
        $this->post('/membership', ['plan' => 'classic', 'name' => 'A', 'email' => 'a@example.com', 'phone' => '1', 'allergies' => 'nuts', 'health_consent' => '1'])->assertRedirect('https://checkout.test/pay');

        $member = Membership::sole();
        $this->assertFalse($member->isValid());
        $this->assertStringNotContainsString('nuts', DB::table('memberships')->value('allergies'));

        $ref = Payment::sole()->reference;
        $this->post('/webhooks/tgi', ['ref' => $ref]);
        $this->post('/webhooks/tgi', ['ref' => $ref]);
        $this->assertSame('2027-04-14', $member->refresh()->ends_on->toDateString()); // 45 days, counted once

        $this->post('/membership/renew', ['number' => $member->number, 'renew_email' => 'a@example.com'])->assertRedirect('https://checkout.test/pay');
        $this->post('/webhooks/tgi', ['ref' => Payment::latest('id')->value('reference')]);
        $this->assertSame('2027-05-29', $member->refresh()->ends_on->toDateString());
    }

    public function test_the_gate_checks_cards(): void
    {
        $device = new GateDevice(['name' => 'Gate', 'is_active' => true]);
        $token = $device->issueToken();
        $device->save();
        $member = $this->member();
        $scan = fn (string $code) => $this->withToken($token)->postJson('/api/gate/scan', ['code' => $code]);

        $this->withToken('wrong')->postJson('/api/gate/scan', ['code' => 'x'])->assertUnauthorized();
        $scan('04:a3:1f:22')->assertJson(['allowed' => true, 'visits_left' => 1])->assertJsonMissingPath('email');
        $scan('04 A3 1F 22')->assertJson(['allowed' => true, 'visits_left' => 1]); // second tap, same day
        $this->travel(1)->days();
        $scan('04A31F22')->assertJson(['allowed' => true, 'visits_left' => 0]);
        $this->travel(1)->days();
        $scan('04A31F22')->assertJson(['allowed' => false]);
        $scan('FFFFFFFF')->assertJson(['allowed' => false, 'message' => 'Card not recognised']);
        $this->assertSame(2, MembershipVisit::where('allowed', true)->count());

        $this->travelTo('2027-04-02 10:00:00');
        $scan('04A31F22')->assertJson(['allowed' => false]);
        $member->update(['status' => 'pending', 'starts_on' => null, 'ends_on' => null]);
        $scan('04A31F22')->assertJson(['allowed' => false, 'message' => 'Membership is not paid for']);
    }

    public function test_swimming_and_restaurant_discounts_follow_the_tier(): void
    {
        Setting::put('swim_fee_kobo', 500000);
        $classic = $this->member();
        $platinum = $this->member('platinum', ['card_uid' => null]);
        $gate = app(GateService::class);
        $this->assertSame(500000, $gate->scan($classic->number, 'swim')['swim_due_kobo']);
        $this->assertSame(0, $gate->scan($platinum->number, 'swim')['swim_due_kobo']);
        $this->assertEquals(9500, app(MemberDiscountService::class)->forOrder(10000, $classic->number)['total']);
        $this->assertEquals(9000, app(MemberDiscountService::class)->forOrder(10000, $platinum->number)['total']);
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(MemberDiscountService::class)->forOrder(10000, 'OCN-000000');
    }

    public function test_a_group_goes_from_enquiry_to_paid_booking(): void
    {
        $this->tgi();
        $single = RoomType::where('slug', 'single-room')->first();
        $this->post('/groups', ['contact_name' => 'G', 'email' => 'g@example.com', 'phone' => '1', 'event_type' => 'retreat', 'starts_on' => '2027-03-10', 'ends_on' => '2027-03-12',
            'people' => 20, 'rooms' => [$single->id => 10], 'space_id' => Space::where('slug', 'lounge-tent')->value('id')])->assertSessionHasNoErrors();
        $this->post('/groups', ['people' => 4])->assertSessionHasErrors('people');

        $quote = \App\Filament\Resources\GroupEnquiryResource::startQuote(GroupEnquiry::sole());
        $this->assertSame(10 * 2 * 4025000 + 3 * 55000000, $quote->total_kobo);
        app(BookingWorkflowService::class)->sendQuote($quote);

        $pay = \Illuminate\Support\Facades\URL::signedRoute('quote.pay', ['quote' => $quote->id]);
        $this->post($pay, ['next_of_kin' => 'K', 'address' => 'A'])->assertRedirect('https://checkout.test/pay');
        $this->travel(40)->minutes(); // the hold has run out, but the rooms are still free
        $this->post('/webhooks/tgi', ['ref' => Payment::sole()->reference]);

        $this->assertSame('paid', $quote->refresh()->status);
        $this->assertSame(10, RoomBooking::where('status', 'confirmed')->distinct()->count('room_id'));
        $this->assertSame('2027-03-13', SpaceBooking::where('status', 'confirmed')->sole()->ends_on->toDateString());
        $this->post('/my-quote/'.$quote->id.'/pay')->assertForbidden();
    }

    public function test_abandoned_browsers_are_settled_by_the_scheduler(): void
    {
        $this->tgi();
        $this->post('/rooms', $this->roomForm());
        $this->travel(5)->minutes();
        $this->artisan('payments:check')->assertSuccessful();
        $this->assertSame('confirmed', RoomBooking::sole()->status);
    }

    public function test_table_reservations_and_messages(): void
    {
        $form = ['full_name' => 'A', 'email' => 'a@example.com', 'tel' => '1', 'noofv' => config('oceanova.tables')[0], 'signin' => '2027-03-14', 'signout' => '19:00'];
        $this->post('/booking', $form)->assertSessionHas('success');
        $this->assertSame('2027-03-14', \App\Models\Booking::sole()->booking_date->toDateString());
        $this->post('/booking', [...$form, 'signout' => '20:00'])->assertSessionHas('error');
        $this->post('/booking', [...$form, 'signout' => '21:30'])->assertSessionHas('success');
        $this->post('/contact', ['name' => 'A', 'email' => 'a@example.com', 'subject' => 'Hi', 'message' => 'Hello there'])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('contact_messages', 1);
    }

    public function test_admin_screens_open_only_for_the_right_roles(): void
    {
        $screens = ['room-types' => 'manager', 'spaces' => 'manager', 'food-packages' => 'manager', 'membership-plans' => 'manager', 'promotions' => 'manager', 'gate-devices' => 'manager', 'payments' => 'manager',
            'room-bookings' => 'front_desk', 'space-bookings' => 'front_desk', 'group-enquiries' => 'front_desk', 'quotes' => 'front_desk', 'memberships' => 'front_desk', 'membership-visits' => 'front_desk',
            'contact-messages' => 'front_desk', 'bookings' => 'front_desk', 'availability-calendar' => 'front_desk', 'gate-check' => 'gate', 'resort-settings' => 'admin'];
        $this->post('/tents', $this->tentForm());
        $this->member();

        $user = fn (string $role) => User::factory()->create(['role' => $role]);
        [$front, $gate, $chef] = [$user('front_desk'), $user('gate'), $user('chef')];
        foreach ($screens as $screen => $lowest) {
            $this->actingAs($user($lowest))->get("/admin/$screen")->assertOk();
            $this->actingAs($chef)->get("/admin/$screen")->assertForbidden();
            if ($lowest !== 'gate') {
                $this->actingAs($gate)->get("/admin/$screen")->assertForbidden();
            }
            if (in_array($lowest, ['manager', 'admin'], true)) {
                $this->actingAs($front)->get("/admin/$screen")->assertForbidden();
            }
        }
    }

    public function test_only_a_super_admin_can_change_a_tiers_period(): void
    {
        $page = \App\Filament\Resources\MembershipPlanResource\Pages\Manage::class;
        $plan = MembershipPlan::first();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        \Livewire\Livewire::test($page)->assertTableActionHidden('edit', $plan);

        $this->actingAs(User::factory()->create(['role' => 'super_admin']));
        \Livewire\Livewire::test($page)->callTableAction('edit', $plan, ['valid_days' => 90, 'price_kobo' => 12500])->assertHasNoTableActionErrors();
        $this->assertSame([90, 1250000], [$plan->refresh()->valid_days, $plan->price_kobo]);
    }

    public function test_staff_can_book_link_cards_and_check_the_gate(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'manager']));
        $type = RoomType::where('slug', 'one-bedroom-flat')->first();
        \Livewire\Livewire::test(\App\Filament\Resources\RoomBookingResource\Pages\Manage::class)
            ->callAction('create', ['room_type_id' => $type->id, 'starts_on' => '2027-03-10', 'ends_on' => '2027-03-11', 'guest_name' => 'W', 'guest_phone' => '1', 'guests' => 1])
            ->assertHasNoActionErrors()->callTableAction('confirm', RoomBooking::sole());
        $this->assertSame('confirmed', RoomBooking::sole()->status);

        $member = $this->member('classic', ['card_uid' => null]);
        \Livewire\Livewire::test(\App\Filament\Resources\MembershipResource\Pages\Manage::class)->callTableAction('card', $member, ['card_uid' => '04:bb:cc:dd'])->assertHasNoTableActionErrors();
        $this->assertSame('04BBCCDD', $member->refresh()->card_uid);

        \Livewire\Livewire::test(\App\Filament\Pages\GateCheck::class)->set('code', '04bbccdd')->call('check')->assertSee('Let in');
        \Livewire\Livewire::test(\App\Filament\Pages\ResortSettings::class)->assertForbidden();
    }
}
