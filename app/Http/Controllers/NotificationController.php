<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    public function index()
    {
        $userId = $this->currentUser()['id_user'];
        $notifications = DB::table('notifikasi')->where(function ($q) use ($userId) {
            $q->where('id_user', $userId)->orWhereNull('id_user');
        })->orderByDesc('tanggal')->paginate(20);
        return view('notifications.index', compact('notifications'));
    }

    public function read(int $id)
    {
        $userId = $this->currentUser()['id_user'];
        DB::table('notifikasi')->where('id_notifikasi', $id)->where(function ($q) use ($userId) { $q->where('id_user', $userId)->orWhereNull('id_user'); })->update(['status' => 'DIBACA']);
        return back()->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    public function readAll()
    {
        $userId = $this->currentUser()['id_user'];
        DB::table('notifikasi')->where(function ($q) use ($userId) { $q->where('id_user', $userId)->orWhereNull('id_user'); })->update(['status' => 'DIBACA']);
        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
