<?php

namespace App\Http\Controllers;

use App\Mail\AdminBookingNotification;
use App\Mail\UserBookingConfirmation;
use App\Models\Booking;
use App\Support\LagosClock;
use App\Support\Staff;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

/** Restaurant TABLE reservations. Rooms and tents have their own controllers. */
class BookingController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        // Field names are kept from the original form: signin is the date and
        // signout is the arrival time.
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'tel' => ['required', 'string', 'max:50'],
            'noofv' => ['required', Rule::in(config('oceanova.tables'))],
            'signin' => ['required', 'date', 'after_or_equal:'.LagosClock::today()],
            'signout' => ['required', 'date_format:H:i,g:ia,g:iA,h:ia,h:iA,g:i a,g:i A'],
        ], [], ['noofv' => 'table', 'signin' => 'date', 'signout' => 'time', 'tel' => 'WhatsApp number']);

        $date = Carbon::parse($data['signin'])->toDateString();
        $time = Carbon::parse($data['signout'])->format('H:i:s');
        preg_match('/(\d+)\s*Guests?/', $data['noofv'], $guests);

        // Two people pressing the button together must not both get the table.
        $booking = Cache::lock('table-booking', 10)->block(5, function () use ($data, $date, $time, $guests) {
            if ($this->tableTaken($data['noofv'], $date, $time)) {
                return null;
            }

            return Booking::create([
                'name' => $data['full_name'],
                'email' => $data['email'],
                'whatsapp_number' => $data['tel'],
                'guest_count' => isset($guests[1]) ? (int) $guests[1] : null,
                'table_id' => $data['noofv'],
                'table_label' => $data['noofv'],
                'booking_date' => $date,
                'booking_time' => $time,
                'status' => 'pending',
            ]);
        });

        if (! $booking) {
            return back()->withInput()->with('error', 'That table is already taken around that time. Please pick another table or time.');
        }

        $payload = array_merge($data, $booking->toArray(), ['signin' => $date, 'signout' => substr($time, 0, 5)]);
        Staff::mail(config('oceanova.staff_emails'), new AdminBookingNotification($payload));
        Staff::mail($data['email'], new UserBookingConfirmation($payload));

        return back()->with('success', 'Your table request has been sent. We will email you to confirm it.');
    }

    private function tableTaken(string $table, string $date, string $time): bool
    {
        $slot = config('oceanova.table_slot_minutes');
        $wanted = Carbon::parse("$date $time");

        return Booking::query()
            ->where('table_label', $table)
            ->whereDate('booking_date', $date)
            ->whereIn('status', ['pending', 'confirmed'])
            ->whereNotNull('booking_time')
            ->get()
            ->contains(fn (Booking $b): bool => abs(Carbon::parse($date.' '.$b->booking_time->format('H:i:s'))->diffInMinutes($wanted)) < $slot);
    }

    public function index()
    {
        abort_unless(Staff::is(Staff::RESERVATIONS), 403);

        return view('bookings.index', ['bookings' => Booking::orderByDesc('created_at')->paginate(25)]);
    }
}
