<?php

namespace App\Http\Controllers;

use App\Models\ReservationAlert;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ReservationNotificationController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['filter' => ['nullable', 'in:all,unread']]);
        $filter = $data['filter'] ?? 'all';
        $query = ReservationAlert::visibleTo($request->user());
        $unread = (clone $query)->whereNull('read_at')->count();
        $notifications = $query->when($filter === 'unread', fn ($q) => $q->whereNull('read_at'))
            ->with('event.reservation.pharmacie')->orderByDesc('id')->paginate(20)->withQueryString();
        $space = $request->user()->role === 'pharmacie' ? 'pharmacie' : 'client';
        $pharmacie = $request->user()->pharmacie;

        return view('notifications.index', compact('notifications', 'unread', 'filter', 'space', 'pharmacie'));
    }

    public function open(Request $request, ReservationAlert $alert)
    {
        $visible = ReservationAlert::visibleTo($request->user())->whereKey($alert->id)->with('event.reservation')->firstOrFail();
        $reservation = $visible->event->reservation;
        Gate::authorize('view', $reservation);
        ReservationAlert::whereKey($visible->id)->whereNull('read_at')->update(['read_at' => now()]);
        $space = $request->user()->role === 'pharmacie' ? 'pharmacie' : 'client';

        return redirect()->route($space.'.reservations.show', $reservation);
    }

    public function markAll(Request $request)
    {
        ReservationAlert::visibleTo($request->user())->whereNull('read_at')->where('created_at', '<=', now())->update(['read_at' => now()]);
        $space = $request->user()->role === 'pharmacie' ? 'pharmacie' : 'client';

        return redirect()->route($space.'.notifications.index')->with('success', 'Vos notifications ont été marquées comme lues.');
    }
}
