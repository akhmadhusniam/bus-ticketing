<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function bookings(Request $request)
    {
        // shortcut: only bookings made while logged in; guest bookings with the same email are not linked (needs email verification first).
        $bookings = $request->user()->bookings()
            ->with(['trip.route.origin', 'trip.route.destination', 'trip.bus.operator', 'passengers'])
            ->latest()
            ->paginate(10);

        return view('account.bookings', ['bookings' => $bookings]);
    }
}
