<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CatalogController extends Controller
{
    public function services(Request $request)
    {
        $query = DB::table('executor_services as es')->join('services as s', 's.id', '=', 'es.service_id')
            ->join('subcategories as sc', 'sc.id', '=', 's.subcategory_id')->join('categories as c', 'c.id', '=', 'sc.category_id')
            ->join('users as u', 'u.id', '=', 'es.executor_id')->join('executor_profiles as p', 'p.user_id', '=', 'u.id')
            ->where('es.is_deleted', false)->where('es.moderation_status', 'approved')->where('s.is_active', true)->where('sc.is_active', true)->where('c.is_active', true)->where('p.moderation_status', 'approved')->where('u.is_blocked', false)
            ->select('es.*', 's.name as service_name', 's.description as service_description', 'sc.name as subcategory', 'c.name as category', 'u.fio', 'u.id as executor_id', 'p.city', 'p.photo as profile_photo')
            ->selectSub(DB::table('executor_services as other')->whereColumn('other.service_id', 'es.service_id')->where('other.is_deleted', false)->where('other.moderation_status', 'approved')->selectRaw('COUNT(DISTINCT other.executor_id)'), 'executor_count');
        if ($request->filled('category')) $query->where('c.id', $request->query('category'));
        if ($request->filled('subcategory')) $query->where('s.subcategory_id', $request->query('subcategory'));
        if ($request->filled('city')) $query->where('p.city', 'like', '%'.$request->query('city').'%');
        if ($request->filled('price_from')) $query->where('es.min_price', '>=', $request->query('price_from'));
        if ($request->filled('price_to')) $query->where('es.min_price', '<=', $request->query('price_to'));
        if ($request->filled('q')) {
            $like = '%'.$request->query('q').'%';
            $query->where(function ($where) use ($like) {
                $where->where('s.name', 'like', $like)->orWhere('s.description', 'like', $like)->orWhere('es.description', 'like', $like);
            });
        }
        $services = $query->orderBy('s.name')->paginate(9)->withQueryString();
        $categories = DB::table('categories')->where('is_active', true)->orderBy('name')->get();
        $subcategories = DB::table('subcategories')->where('is_active', true)->orderBy('name')->get();
        return view('catalog.services', compact('services', 'categories', 'subcategories'));
    }

    public function executors(Request $request)
    {
        return $this->listing($request, 'Исполнители', 'Проверенные специалисты', 'Выберите исполнителя по опыту, рейтингу, городу и стоимости услуг.', 'executors');
    }

    private function listing(Request $request, string $title, string $eyebrow, string $lead, string $active)
    {
        $q = trim((string)$request->query('q', ''));
        $category = (int)$request->query('category', 0);
        $subcategory = (int)$request->query('subcategory', 0);
        $city = trim((string)$request->query('city', ''));
        $priceFrom = $request->filled('price_from') ? (float)$request->query('price_from') : null;
        $priceTo = $request->filled('price_to') ? (float)$request->query('price_to') : null;
        $rating = (float)$request->query('rating', 0);
        $sort = (string)$request->query('sort', 'recommended');

        $ratingQuery = DB::table('reviews as r')->whereColumn('r.executor_id', 'u.id')->where('r.is_hidden', false);
        $query = DB::table('users as u')->join('executor_profiles as p', 'p.user_id', '=', 'u.id')
            ->where('p.moderation_status', 'approved')->where('u.is_blocked', false)
            ->select('u.id', 'u.fio', 'p.organization', 'p.city', 'p.description', 'p.photo')
            ->selectSub((clone $ratingQuery)->selectRaw('ROUND(AVG(r.rating), 1)'), 'rating')
            ->selectSub((clone $ratingQuery)->where('r.rating', '>=', 4)->selectRaw('COUNT(*)'), 'positive')
            ->selectSub(DB::table('offers as o')->join('requests as rq', 'rq.id', '=', 'o.request_id')
                ->whereColumn('o.executor_id', 'u.id')->where('o.status', 'accepted')->where('rq.status', 'completed')->selectRaw('COUNT(*)'), 'done')
            ->selectSub(DB::table('executor_services as es')->whereColumn('es.executor_id', 'u.id')->where('es.is_deleted', false)->where('es.moderation_status', 'approved')->selectRaw('MIN(es.min_price)'), 'min_price');

        if ($q !== '') {
            $like = '%'.$q.'%';
            $query->where(function ($sub) use ($like) {
                $sub->where('u.fio', 'like', $like)->orWhere('p.description', 'like', $like)
                    ->orWhere('p.organization', 'like', $like)
                    ->orWhereExists(function ($exists) use ($like) {
                        $exists->selectRaw('1')->from('executor_services as es')->join('services as s', 's.id', '=', 'es.service_id')
                            ->whereColumn('es.executor_id', 'u.id')->where('es.is_deleted', false)->where('es.moderation_status', 'approved')
                            ->where(function ($w) use ($like) { $w->where('s.name', 'like', $like)->orWhere('es.description', 'like', $like); });
                    });
            });
        }
        if ($category) {
            $query->where(function ($sub) use ($category) {
                $sub->where('p.main_category_id', $category)->orWhereExists(function ($exists) use ($category) {
                    $exists->selectRaw('1')->from('executor_services as es')->join('services as s', 's.id', '=', 'es.service_id')
                        ->join('subcategories as sc', 'sc.id', '=', 's.subcategory_id')
                        ->whereColumn('es.executor_id', 'u.id')->where('es.is_deleted', false)->where('es.moderation_status', 'approved')->where('sc.category_id', $category);
                });
            });
        }
        if ($subcategory) {
            $query->whereExists(function ($exists) use ($subcategory) {
                $exists->selectRaw('1')->from('executor_services as es')->join('services as s', 's.id', '=', 'es.service_id')
                    ->whereColumn('es.executor_id', 'u.id')->where('es.is_deleted', false)->where('es.moderation_status', 'approved')->where('s.subcategory_id', $subcategory);
            });
        }
        if ($city !== '') $query->where('p.city', 'like', '%'.$city.'%');
        if ($priceFrom !== null || $priceTo !== null) {
            $query->whereExists(function ($exists) use ($priceFrom, $priceTo) {
                $exists->selectRaw('1')->from('executor_services as es')->whereColumn('es.executor_id', 'u.id')->where('es.is_deleted', false)->where('es.moderation_status', 'approved')
                    ->when($priceFrom !== null, fn($w) => $w->where('es.min_price', '>=', $priceFrom))
                    ->when($priceTo !== null, fn($w) => $w->where('es.min_price', '<=', $priceTo));
            });
        }
        if ($rating > 0) {
            $query->whereRaw('(SELECT AVG(rating) FROM reviews WHERE executor_id = u.id AND is_hidden = 0) >= ?', [$rating]);
        }

        $orders = [
            'recommended' => ['rating','positive','done'],
            'rating' => ['rating','done'],
            'orders' => ['done','rating'],
            'price' => ['min_price','done'],
        ];
        if (!isset($orders[$sort])) $sort = 'recommended';
        if ($sort === 'price') {
            $query->orderByRaw('min_price IS NULL')->orderBy('min_price');
        } else {
            foreach ($orders[$sort] as $field) $query->orderByDesc($field);
        }

        $executors = $query->paginate(5)->withQueryString();
        $tags = HomeController::tagsFor($executors->getCollection()->pluck('id')->all());
        $categories = DB::table('categories')->where('is_active', true)->orderBy('name')->get();
        $subcategories = DB::table('subcategories')->where('is_active', true)->orderBy('name')->get();

        return view('catalog.index', compact('title', 'eyebrow', 'lead', 'active', 'executors', 'tags', 'categories', 'subcategories', 'q', 'category', 'subcategory', 'city', 'priceFrom', 'priceTo', 'rating', 'sort'));
    }
}
