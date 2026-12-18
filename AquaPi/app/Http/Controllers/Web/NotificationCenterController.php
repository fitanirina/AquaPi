<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class NotificationCenterController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['etat' => ['nullable', 'in:toutes,non_lues,lues']]);
        $query = $request->user()->notifications()->latest();
        if ($request->input('etat') === 'non_lues') $query->whereNull('read_at');
        if ($request->input('etat') === 'lues') $query->whereNotNull('read_at');
        $items = $query->paginate(20)->appends($request->query());
        return view('operations.notifications', compact('items'));
    }

    public function markRead(Request $request, $notification)
    {
        $item = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        if (! $item->read_at) $item->markAsRead();
        return back()->with('status', 'Notification marquée comme lue.');
    }

    public function markAllRead(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);
        return back()->with('status', 'Toutes les notifications ont été marquées comme lues.');
    }
}
