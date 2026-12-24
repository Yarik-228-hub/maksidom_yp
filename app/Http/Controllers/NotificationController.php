<?php
namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    public function index()
    {
        $this->checkUser();
        $notifications = DB::table('notifications')->where('user_id', Auth::id())
            ->orderByDesc('created_at')->paginate(20);
        $unread = DB::table('notifications')->where('user_id', Auth::id())->where('is_read', false)->count();
        return view('notifications.index', compact('notifications','unread'));
    }

    public function read($id)
    {
        $this->checkUser();
        DB::table('notifications')->where('id', $id)->where('user_id', Auth::id())->update(['is_read' => true]);
        return back();
    }

    public function readAll()
    {
        $this->checkUser();
        DB::table('notifications')->where('user_id', Auth::id())->where('is_read', false)->update(['is_read' => true]);
        return back()->with('success', 'Все уведомления отмечены как прочитанные.');
    }
}
