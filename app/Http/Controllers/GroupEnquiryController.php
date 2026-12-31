<?php

namespace App\Http\Controllers;

use App\Models\FoodPackage;
use App\Models\GroupEnquiry;
use App\Models\RoomType;
use App\Models\Space;
use App\Services\BookingWorkflowService;
use App\Support\LagosClock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GroupEnquiryController extends Controller
{
    public function create()
    {
        return view('groups', ['types' => RoomType::query()->onSale()->get(), 'spaces' => Space::query()->onSale()->get(), 'packages' => FoodPackage::query()->onSale()->get()]);
    }

    public function store(Request $request, BookingWorkflowService $workflow): RedirectResponse
    {
        $data = $request->validate([
            'contact_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'organisation' => ['nullable', 'string', 'max:255'],
            'event_type' => ['required', Rule::in(array_keys(GroupEnquiry::EVENT_TYPES))],
            'starts_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.LagosClock::today()],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'people' => ['required', 'integer', 'min:5', 'max:5000'],
            'people_per_room' => ['nullable', 'integer', 'min:1', 'max:10'],
            'rooms' => ['nullable', 'array'],
            'rooms.*' => ['nullable', 'integer', 'min:0', 'max:50'],
            'space_id' => ['nullable', Rule::exists('spaces', 'id')->where('is_active', true)],
            'food_package_id' => ['nullable', Rule::exists('food_packages', 'id')->where('is_active', true)],
            'allergies' => ['nullable', 'string', 'max:2000'],
            'allergy_consent' => ['required_with:allergies', 'nullable', 'in:1,on'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ], ['people.min' => 'Groups start from 5 people. For fewer, please book a room online.', 'allergy_consent.required_with' => 'Please tick the box so we may keep the allergy details.']);

        $known = RoomType::query()->pluck('id')->all();
        $data['rooms'] = collect($data['rooms'] ?? [])->filter(fn ($n, $id): bool => (int) $n > 0 && in_array((int) $id, $known, true))
            ->map(fn ($n, $id): array => ['room_type_id' => (int) $id, 'quantity' => (int) $n])->values()->all();
        unset($data['allergy_consent']);

        $workflow->announceEnquiry(GroupEnquiry::create([...$data, 'reference' => BookingWorkflowService::reference('GE')]));

        return redirect()->route('groups')->with('success', 'Thank you. Your request has reached us and we will email you a quote.');
    }
}
