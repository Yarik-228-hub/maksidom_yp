<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    private function executorQuery()
    {
        $reviews = DB::table('reviews as r')->whereColumn('r.executor_id', 'u.id')->where('r.is_hidden', false);
        return DB::table('users as u')
            ->join('executor_profiles as p', 'p.user_id', '=', 'u.id')
            ->where('p.moderation_status', 'approved')
            ->where('u.is_blocked', false)
            ->select('u.id', 'u.fio', 'u.phone', 'u.email', 'p.organization', 'p.city', 'p.description', 'p.contacts', 'p.photo')
            ->selectSub((clone $reviews)->selectRaw('ROUND(AVG(r.rating), 1)'), 'rating')
            ->selectSub((clone $reviews)->where('r.rating', '>=', 4)->selectRaw('COUNT(*)'), 'positive')
            ->selectSub(DB::table('offers as o')->join('requests as q', 'q.id', '=', 'o.request_id')
                ->whereColumn('o.executor_id', 'u.id')->where('o.status', 'accepted')->where('q.status', 'completed')
                ->selectRaw('COUNT(*)'), 'done')
            ->selectSub(DB::table('executor_services as es')->whereColumn('es.executor_id', 'u.id')
                ->where('es.is_deleted', false)->where('es.moderation_status', 'approved')->selectRaw('MIN(es.min_price)'), 'min_price');
    }

    public function index()
    {
        $categories = DB::table('categories')->where('is_active', true)->orderBy('name')->get();

        $popular = DB::table('categories as c')
            ->where('c.is_active', true)
            ->select('c.id', 'c.name', 'c.description')
            ->selectSub(DB::table('requests as r')->whereColumn('r.category_id', 'c.id')
                ->where('r.status', 'completed')->selectRaw('COUNT(*)'), 'done')
            ->selectSub(DB::table('executor_services as es')
                ->join('services as s', 's.id', '=', 'es.service_id')
                ->join('subcategories as sc', 'sc.id', '=', 's.subcategory_id')
                ->join('executor_profiles as ep', 'ep.user_id', '=', 'es.executor_id')
                ->whereColumn('sc.category_id', 'c.id')->where('es.is_deleted', false)->where('es.moderation_status', 'approved')
                ->where('ep.moderation_status', 'approved')->selectRaw('COUNT(DISTINCT es.executor_id)'), 'executors')
            ->orderByDesc('done')->orderBy('c.name')->limit(4)->get();

        $executors = $this->executorQuery()->orderByDesc('rating')->orderByDesc('positive')->orderByDesc('done')->limit(3)->get();

        $requests = DB::table('requests as r')
            ->join('categories as c', 'c.id', '=', 'r.category_id')
            ->where('r.status', 'open')->where('r.is_blocked', false)
            ->select('r.*', 'c.name as category')
            ->orderByDesc('r.created_at')->limit(3)->get();

        $tags = $this->tagsFor($executors->pluck('id')->all());

        return view('home', compact('categories', 'popular', 'executors', 'requests', 'tags'));
    }

    public function services(Request $request)
    {
        return app(CatalogController::class)->services($request);
    }

    public function executors(Request $request)
    {
        return app(CatalogController::class)->executors($request);
    }

    public function executor($id)
    {
        $executor = $this->executorQuery()->where('u.id', $id)->firstOrFail();

        $services = DB::table('executor_services as es')
            ->join('services as s', 's.id', '=', 'es.service_id')
            ->join('subcategories as sc', 'sc.id', '=', 's.subcategory_id')
            ->join('categories as c', 'c.id', '=', 'sc.category_id')
            ->where('es.executor_id', $id)->where('es.is_deleted', false)->where('es.moderation_status', 'approved')->where('s.is_active', true)
            ->select('es.*', 's.name as service_name', 'sc.name as subcategory', 'c.name as category')
            ->orderBy('es.id')->get();

        $portfolio = DB::table('portfolio')->where('executor_id', $id)->where('moderation_status', 'approved')->orderByDesc('created_at')->get();

        $reviews = DB::table('reviews as r')
            ->join('users as u', 'u.id', '=', 'r.customer_id')
            ->join('requests as q', 'q.id', '=', 'r.request_id')
            ->where('r.executor_id', $id)->where('r.is_hidden', false)
            ->select('r.*', 'u.fio as customer_name', 'q.title as request_title')
            ->orderByDesc('r.created_at')->limit(20)->get();

        return view('executors.show', compact('executor', 'services', 'portfolio', 'reviews'));
    }

    public function how()
    {
        return view('how');
    }

    public function contacts()
    {
        return view('contacts');
    }

    public function sendFeedback(Request $request)
    {
        $data = $request->validate([
            'name' => ['required','string','max:100'],
            'email' => ['required','email','max:150'],
            'subject' => ['required','string','max:150'],
            'message' => ['required','string','min:5','max:5000'],
        ]);

        DB::table('feedback_messages')->insert([
            'user_id' => Auth::id(),
            'name' => $data['name'],
            'email' => $data['email'],
            'subject' => $data['subject'],
            'message' => $data['message'],
            'created_at' => now(),
        ]);

        foreach (DB::table('users')->where('role', 'admin')->pluck('id') as $adminId) {
            DB::table('notifications')->insert([
                'user_id' => $adminId,
                'text' => 'Новое сообщение обратной связи: '.$data['subject'],
                'is_read' => false,
                'created_at' => now(),
            ]);
        }

        return back()->with('success', 'Сообщение отправлено. Спасибо за обращение!');
    }

    public static function tagsFor(array $ids)
    {
        if (!$ids) return collect();
        return DB::table('executor_services as es')
            ->join('services as s', 's.id', '=', 'es.service_id')
            ->whereIn('es.executor_id', $ids)->where('es.is_deleted', false)->where('es.moderation_status', 'approved')
            ->select('es.executor_id', 's.name')
            ->orderBy('es.id')->get()->groupBy('executor_id');
    }
}
