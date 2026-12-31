<?php

namespace Database\Seeders;

use App\Models\FoodPackage;
use App\Models\MembershipPlan;
use App\Models\RoomType;
use App\Models\Space;
use App\Models\SpaceArea;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

/**
 * Starting content for rooms, tents, food and membership.
 * Safe to run on every deploy: it only adds what is missing and never
 * changes something staff have edited in the admin.
 */
class ResortSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['front_desk', 'gate'] as $role) {
            Role::findOrCreate($role);
        }

        // PLACEHOLDER prices until the owner sets them in the admin.
        $rooms = [
            ['Single Room', 'single-room', 40250, 2, 12, 'Single', 'A quiet room for one or two, a short walk from the tents and the beach.'],
            ['One Bedroom Flat', 'one-bedroom-flat', 109250, 2, 2, '1-Bed Flat', 'A separate bedroom and living room, for a longer or slower stay.'],
            ['Two Bedroom Flat', 'two-bedroom-flat', 172500, 4, 2, '2-Bed Flat', 'Two bedrooms around one living room, for families and small teams.'],
        ];
        foreach ($rooms as $i => [$name, $slug, $naira, $capacity, $units, $unitName, $text]) {
            $type = RoomType::firstOrCreate(['slug' => $slug], ['name' => $name, 'price_kobo' => $naira * 100, 'capacity' => $capacity, 'description' => $text,
                'features' => ['Breakfast included, 7am to 10am', 'Swimming for house guests'], 'sort_order' => $i + 1]);

            if ($type->wasRecentlyCreated) {
                for ($n = 1; $n <= $units; $n++) {
                    $type->rooms()->create(['name' => sprintf('%s %02d', $unitName, $n)]);
                }
            }
        }

        $restaurant = SpaceArea::firstOrCreate(['name' => 'Restaurant tent']);
        $lounge = SpaceArea::firstOrCreate(['name' => 'Lounge tent']);
        $beach = SpaceArea::firstOrCreate(['name' => 'Beachfront']);
        $spaces = [
            ['Restaurant Tent', 'restaurant-tent', 750000, 500, [$restaurant], 'For dinners, conferences and receptions.'],
            ['Lounge Tent', 'lounge-tent', 550000, 500, [$lounge], 'A relaxed tent for parties, team days and evening events.'],
            ['Both Tents', 'both-tents', 1200000, 1000, [$restaurant, $lounge], 'The two tents together, for up to 1,000 people.'],
            ['Both Tents and Beachfront', 'both-tents-and-beachfront', 1500000, 1000, [$restaurant, $lounge, $beach], 'Everything, extended to the sand. Made for weddings.'],
        ];
        foreach ($spaces as $i => [$name, $slug, $naira, $capacity, $areas, $text]) {
            $space = Space::firstOrCreate(['slug' => $slug], ['name' => $name, 'price_kobo' => $naira * 100, 'capacity' => $capacity, 'description' => $text, 'sort_order' => $i + 1]);
            if ($space->wasRecentlyCreated) {
                $space->areas()->sync(collect($areas)->pluck('id'));
            }
        }

        foreach ([['Student', 7500, null], ['Premium', 16500, null], ['Gold', 23500, 2], ['Executive', 35000, 5]] as $i => [$name, $naira, $options]) {
            FoodPackage::firstOrCreate(['slug' => strtolower($name)], ['name' => $name, 'price_kobo' => $naira * 100, 'meal_options' => $options,
                'description' => $options ? "Choose from {$options} meal options." : 'A set meal for each person.', 'sort_order' => $i + 1]);
        }

        // The upper tiers have no price yet, so they cannot be bought online.
        $plans = [
            ['Classic', 10000, 2, 5, 5, 0, 'Two visits a month, with money off food, rooms and tents.'],
            ['Gold', null, 5, 5, 5, 0, 'Five visits a month, with money off food, rooms and tents.'],
            ['Platinum', null, null, 10, 10, 100, 'Come as often as you like, and swim for free.'],
        ];
        foreach ($plans as $i => [$name, $naira, $visits, $food, $room, $swim, $text]) {
            MembershipPlan::firstOrCreate(['slug' => strtolower($name)], ['name' => $name, 'price_kobo' => $naira ? $naira * 100 : null, 'valid_days' => 30,
                'monthly_visits' => $visits, 'food_discount' => $food, 'room_discount' => $room, 'tent_discount' => 20, 'swim_discount' => $swim,
                'description' => $text, 'sort_order' => $i + 1]);
        }
    }
}
