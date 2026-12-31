<?php

namespace App\Http\Controllers;

use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Services\BookingWorkflowService;
use App\Services\PaymentGatewayService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class MembershipController extends Controller
{
    use TakesBookings;

    public function index()
    {
        return view('membership', ['plans' => MembershipPlan::query()->onSale()->get()]);
    }

    public function store(Request $request, BookingWorkflowService $workflow, PaymentGatewayService $payments): RedirectResponse
    {
        $data = $request->validate([
            'plan' => ['required', 'string', 'exists:membership_plans,slug'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:1000'],
            'next_of_kin_name' => ['nullable', 'string', 'max:255'],
            'next_of_kin_phone' => ['nullable', 'string', 'max:50'],
            'allergies' => ['nullable', 'string', 'max:2000'],
            'genotype' => ['nullable', 'in:AA,AS,AC,SS,SC,CC'],
            'health_notes' => ['nullable', 'string', 'max:2000'],
            'health_consent' => ['nullable', 'in:1,on'],
        ]);

        $hasHealth = filled($data['allergies'] ?? null) || filled($data['genotype'] ?? null) || filled($data['health_notes'] ?? null);
        if ($hasHealth && empty($data['health_consent'])) {
            throw ValidationException::withMessages(['health_consent' => 'Please tick the box so we may keep your health details, or leave them out.']);
        }

        $plan = MembershipPlan::query()->where('is_active', true)->where('slug', $data['plan'])->firstOrFail();
        if (! $plan->price_kobo) {
            throw ValidationException::withMessages(['plan' => "{$plan->name} is not on sale online yet. Please contact us to join."]);
        }

        if (Membership::query()->where('email', $data['email'])->where('status', '!=', 'pending')->exists()) {
            throw ValidationException::withMessages(['email' => 'This email already has a membership. Please renew it below.']);
        }

        unset($data['plan'], $data['health_consent']);
        $member = Membership::create([...$data, 'number' => Membership::newNumber(), 'membership_plan_id' => $plan->id, 'status' => 'pending', 'health_consent_at' => $hasHealth ? now() : null]);

        return $this->payOrAsk($member, $workflow, $payments);
    }

    public function renew(Request $request, BookingWorkflowService $workflow, PaymentGatewayService $payments): RedirectResponse
    {
        $data = $request->validateWithBag('renew', ['number' => ['required', 'string', 'max:20'], 'renew_email' => ['required', 'email']]);
        $member = Membership::query()->with('plan')->where('number', strtoupper(trim($data['number'])))->first();

        if (! $member || strcasecmp($member->email, trim($data['renew_email'])) !== 0 || ! $member->canBePaid()) {
            throw ValidationException::withMessages(['number' => 'We could not find a membership to renew with that number and email address.'])->errorBag('renew');
        }

        return $this->payOrAsk($member, $workflow, $payments);
    }

    /** The plain page a member opens from their email. No health details here. */
    public function show(Membership $membership)
    {
        return view('my-membership', ['member' => $membership->load('plan')]);
    }

    private function payOrAsk(Membership $member, BookingWorkflowService $workflow, PaymentGatewayService $payments): RedirectResponse
    {
        if ($payments->isReady()) {
            return $this->pay($member, $payments, route('membership'));
        }

        $workflow->tellStaff('Membership request', 'Online payment is off, so please contact this person to take payment.', ['Name' => $member->name, 'Phone' => $member->phone, 'Email' => $member->email, 'Plan' => $member->plan->name, 'Number' => $member->number]);

        return redirect()->route('membership')->with('success', 'Your request has been sent. We will contact you about payment.');
    }
}
