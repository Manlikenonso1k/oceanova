<?php

namespace Tests\Feature;

use App\Filament\Resources\GroupEnquiryResource;
use App\Models\GroupEnquiry;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\RoomBooking;
use App\Models\SpaceBooking;
use App\Services\BookingWorkflowService;
use Database\Seeders\MenuCatalogSeeder;
use Database\Seeders\ResortSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_public_page_opens_with_and_without_data(): void
    {
        $pages = ['/', '/rooms', '/tents', '/groups', '/membership', '/menu', '/reservation', '/about', '/contact'];
        foreach ($pages as $page) {
            $this->get($page)->assertOk();
        }

        $this->seed([ResortSeeder::class, MenuCatalogSeeder::class]);
        foreach ($pages as $page) {
            $this->get($page)->assertOk()->assertDontSee('colorlib');
        }
        $this->get('/rooms')->assertSee('₦40,250');
        $this->get('/membership')->assertSee('Price on request');
        foreach (['/chef' => '/about', '/blog' => '/'] as $old => $new) {
            $this->get($old)->assertRedirect($new);
        }
    }

    public function test_prices_and_calendars_answer(): void
    {
        $this->seed(ResortSeeder::class);
        $start = now()->addDays(10)->toDateString();
        $end = now()->addDays(12)->toDateString();
        $this->getJson("/price/room?room=single-room&starts_on=$start&ends_on=$end")->assertOk()->assertJson(['available' => true, 'total' => '₦80,500']);
        $this->getJson("/price/tent?space=both-tents&starts_on=$start&guests=100&food=student")->assertOk()->assertJson(['total' => '₦1,950,000']);
        $this->getJson("/price/room?room=single-room&starts_on=$end&ends_on=$start")->assertStatus(422);
        $this->getJson('/calendar/tent/both-tents')->assertOk()->assertJsonStructure(['today', 'days']);
    }

    public function test_checking_prices_does_not_use_up_the_booking_limit(): void
    {
        foreach (range(1, 15) as $i) {
            $this->getJson('/price/room');
        }
        $this->post('/rooms')->assertRedirect()->assertSessionHasErrors('room');
    }

    public function test_guest_pages_need_their_signed_link(): void
    {
        $this->seed(ResortSeeder::class);
        $workflow = BookingWorkflowService::class;
        $dates = ['starts_on' => now()->addDays(3)->toDateString(), 'ends_on' => now()->addDays(4)->toDateString()];
        $guest = ['reference' => 'X-1', 'guest_name' => 'Ada', 'guest_email' => 'a@example.com', 'total_kobo' => 100, ...$dates];

        foreach (array_keys(RoomBooking::statuses()) as $i => $status) {
            $booking = RoomBooking::create([...$guest, 'reference' => "R-$i", 'room_type_id' => 1, 'status' => $status, 'hold_expires_at' => now()->addMinutes(5), 'rejection_reason' => 'Full']);
            $this->get($workflow::bookingUrl($booking))->assertOk()->assertSee("R-$i");
        }
        $this->get('/my-booking/room/1')->assertForbidden();
        $this->get($workflow::bookingUrl(SpaceBooking::create([...$guest, 'space_id' => 1, 'status' => 'confirmed'])))->assertOk();

        $member = Membership::create(['number' => 'OCN-1', 'membership_plan_id' => MembershipPlan::value('id'), 'name' => 'Ada', 'email' => 'a@example.com', 'phone' => '1', 'allergies' => 'peanuts']);
        $this->get($workflow::membershipUrl($member))->assertOk()->assertDontSee('peanuts');
        $this->get('/my-membership/'.$member->id)->assertForbidden();

        $quote = GroupEnquiryResource::startQuote(GroupEnquiry::create(['reference' => 'G', 'contact_name' => 'Ada', 'email' => 'a@example.com', 'phone' => '1', 'event_type' => 'retreat', 'people' => 9, 'space_id' => 1, ...$dates]));
        $this->get($workflow::quoteUrl($quote))->assertNotFound(); // still a draft
        $quote->update(['status' => 'sent']);
        $this->get($workflow::quoteUrl($quote))->assertOk()->assertSee('Restaurant Tent');
    }
}
