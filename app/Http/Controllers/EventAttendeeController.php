<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Mail\EventAttendanceConfirmed;
use App\Models\Event;
use App\Models\EventAttendee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class EventAttendeeController extends Controller
{
    public function store(Request $request, Event $event): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
        ]);

        $attendee = EventAttendee::updateOrCreate(
            [
                'event_id' => $event->id,
                'email' => $data['email'],
            ],
            [
                'name' => $data['name'],
            ],
        );

        $attendee->load('event');

        rescue(fn () => Mail::to($attendee->email)->send(new EventAttendanceConfirmed($attendee)));

        return back();
    }
}
