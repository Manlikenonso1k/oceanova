<?php

namespace App\Http\Controllers;

use App\Mail\Notice;
use App\Models\ContactMessage;
use App\Support\Staff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'subject' => ['nullable', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        ContactMessage::create($data);

        Staff::mail(config('oceanova.staff_emails'), new Notice(
            title: 'New message from the website',
            intro: $data['message'],
            rows: ['Name' => $data['name'], 'Email' => $data['email'], 'Phone' => $data['phone'] ?? null, 'Subject' => $data['subject'] ?? null],
            replyToEmail: $data['email'],
        ));

        return back()->with('success', 'Thank you. Your message has reached us and we will reply soon.');
    }
}
