<?php

namespace App\Http\Controllers;

use App\Models\Quote;
use App\Models\RoomBooking;
use App\Models\SpaceBooking;
use App\Services\BookingWorkflowService;
use App\Services\PaymentGatewayService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

/** The signed pages a guest opens from an email or after paying. */
class GuestPageController extends Controller
{
    use TakesBookings;

    public function booking(string $type, int $id)
    {
        $booking = $this->find($type, $id);

        return view('my-booking', ['booking' => $booking, 'type' => $type, 'payUrl' => $booking->canBePaid() ? URL::signedRoute('booking.pay', compact('type', 'id')) : null]);
    }

    public function payBooking(string $type, int $id, PaymentGatewayService $payments): RedirectResponse
    {
        $booking = $this->find($type, $id);

        return $this->pay($booking, $payments, BookingWorkflowService::bookingUrl($booking));
    }

    public function quote(Quote $quote, PaymentGatewayService $payments)
    {
        abort_if(in_array($quote->status, ['draft', 'cancelled'], true), 404);

        return view('my-quote', ['quote' => $quote->load('enquiry', 'space'), 'payUrl' => $quote->canBePaid() && $payments->isReady() ? URL::signedRoute('quote.pay', ['quote' => $quote->id]) : null]);
    }

    public function payQuote(Request $request, Quote $quote, BookingWorkflowService $workflow, PaymentGatewayService $payments): RedirectResponse
    {
        abort_unless($quote->canBePaid() && $payments->isReady(), 404);

        $quote->update($request->validate(['next_of_kin' => ['required', 'string', 'max:255'], 'address' => ['required', 'string', 'max:1000']]));

        try {
            $workflow->holdQuote($quote);
        } catch (ValidationException $e) {
            $workflow->tellStaff('Quote '.$quote->reference.' can no longer be booked', $e->getMessage(), ['Contact' => $quote->enquiry->contact_name, 'Phone' => $quote->enquiry->phone]);

            return redirect()->to(BookingWorkflowService::quoteUrl($quote))->with('error', $e->getMessage().' We have told our team, and they will contact you with other options.');
        }

        return $this->pay($quote, $payments, BookingWorkflowService::quoteUrl($quote));
    }

    private function find(string $type, int $id): RoomBooking|SpaceBooking
    {
        return ($type === 'room' ? RoomBooking::with('roomType') : SpaceBooking::with('space'))->findOrFail($id);
    }
}
