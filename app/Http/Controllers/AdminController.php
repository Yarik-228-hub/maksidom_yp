<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;

class AdminController extends Controller
{
    public function dashboard(Request $request)
    {
        $this->checkAdmin();
        $periods = ['all'=>'Весь период','month'=>'Текущий месяц','3m'=>'Последние 3 месяца','6m'=>'Последние 6 месяцев','year'=>'Текущий год'];
        $period = array_key_exists($request->query('period','all'), $periods) ? $request->query('period','all') : 'all';
        $since = match ($period) {
            'month' => now()->startOfMonth(),
            '3m' => now()->subMonths(3)->startOfDay(),
            '6m' => now()->subMonths(6)->startOfDay(),
            'year' => now()->startOfYear(),
            default => null,
        };

        $userQuery = DB::table('users');
        if ($since) $userQuery->where('created_at', '>=', $since);
        $customers = (clone $userQuery)->where('role','customer')->count();
        $executors = (clone $userQuery)->where('role','executor')->count();
        $approved = DB::table('executor_profiles')->join('users','users.id','=','executor_profiles.user_id')
            ->where('moderation_status','approved')->when($since, fn($q) => $q->where('users.created_at','>=',$since))->count();

        $requestQuery = DB::table('requests')->when($since, fn($q) => $q->where('created_at','>=',$since));
        $byStatus = (clone $requestQuery)->select('status', DB::raw('COUNT(*) as n'))->groupBy('status')->pluck('n','status');
        $avgRating = DB::table('reviews')->where('is_hidden', false)->when($since, fn($q) => $q->where('created_at','>=',$since))->avg('rating');
        $popular = DB::table('categories as c')->leftJoin('requests as r', function ($join) use ($since) {
                $join->on('r.category_id','=','c.id')->where('r.status','=','completed');
                if ($since) $join->where('r.created_at','>=',$since);
            })->select('c.name', DB::raw('COUNT(r.id) as n'))->groupBy('c.id','c.name')
            ->orderByDesc('n')->orderBy('c.name')->limit(6)->get();

        $cards = [
            'Заказчиков' => $customers,
            'Исполнителей' => $executors,
            'Прошли модерацию' => $approved,
            'Создано заявок' => $byStatus->sum(),
            'Открытых заявок' => $byStatus['open'] ?? 0,
            'Активных заказов' => ($byStatus['choosing'] ?? 0) + ($byStatus['in_progress'] ?? 0) + ($byStatus['review'] ?? 0),
            'Завершённых заказов' => $byStatus['completed'] ?? 0,
            'Отменённых заказов' => $byStatus['cancelled'] ?? 0,
            'Средний рейтинг' => $avgRating === null ? '—' : number_format((float)$avgRating, 2),
        ];
        return view('admin.dashboard', compact('periods','period','cards','byStatus','popular'));
    }

    public function moderation()
    {
        $this->checkAdmin();
        $executors = DB::table('executor_profiles as p')->join('users as u','u.id','=','p.user_id')
            ->select('u.id','u.fio','u.login','u.email','u.phone','u.is_blocked','p.*')
            ->orderByRaw("CASE p.moderation_status WHEN 'pending' THEN 0 WHEN 'rejected' THEN 1 ELSE 2 END")
            ->orderBy('u.created_at')->paginate(15);
        return view('admin.moderation', compact('executors'));
    }

    public function updateModeration(Request $request, int $id)
    {
        $this->checkAdmin();
        $data = $request->validate([
            'status' => ['required', Rule::in(['approved','rejected','blocked'])],
            'moderation_comment' => ['nullable','string','max:500'],
        ]);
        $profile = DB::table('executor_profiles')->where('user_id',$id)->first();
        abort_unless($profile,404);

        DB::table('executor_profiles')->where('user_id',$id)->update([
            'moderation_status' => $data['status'],
            'moderation_comment' => $data['status'] === 'rejected' ? ($data['moderation_comment'] ?? 'Профиль требует исправлений.') : null,
        ]);
        $message = match ($data['status']) {
            'approved' => 'Ваш профиль исполнителя одобрен. Теперь вы можете отправлять предложения.',
            'rejected' => 'Профиль отклонён. Замечания администратора: '.($data['moderation_comment'] ?? 'Исправьте данные и отправьте повторно.'),
            default => 'Деятельность исполнителя приостановлена администратором.',
        };
        DB::table('notifications')->insert([
            'user_id'=>$id,'text'=>$message,'is_read'=>false,'created_at'=>now(),
        ]);
        return back()->with('success','Статус профиля обновлён.');
    }

    public function users(Request $request)
    {
        $this->checkAdmin();
        $query = DB::table('users')->select('id','fio','login','phone','email','role','is_blocked','created_at')->orderByDesc('created_at');
        if ($request->filled('role')) $query->where('role',$request->query('role'));
        if ($request->filled('q')) {
            $like = '%'.$request->query('q').'%';
            $query->where(fn($q) => $q->where('fio','like',$like)->orWhere('login','like',$like)->orWhere('email','like',$like));
        }
        $users = $query->paginate(15)->withQueryString();
        return view('admin.users', compact('users'));
    }

    public function user(int $id)
    {
        $this->checkAdmin();
        $user = DB::table('users')->where('id',$id)->first();
        abort_unless($user,404);
        $profile = $user->role === 'executor' ? DB::table('executor_profiles')->where('user_id',$id)->first() : null;
        if ($user->role === 'executor') {
            $orders = DB::table('requests as r')->join('offers as o','o.request_id','=','r.id')
                ->where('o.executor_id',$id)->where('o.status','accepted')
                ->whereIn('r.status',['in_progress','review'])->select('r.id','r.title','r.status')->orderByDesc('r.id')->get();
        } else {
            $orders = DB::table('requests')->where('customer_id',$id)->whereIn('status',['open','choosing','in_progress','review'])
                ->select('id','title','status')->orderByDesc('id')->get();
        }
        return view('admin.user', compact('user','profile','orders'));
    }

    public function saveUser(Request $request, int $id)
    {
        $this->checkAdmin();
        $data = $request->validate([
            'fio' => ['required','max:150','regex:/^[А-Яа-яЁё\\s\\-]+$/u'],
            'phone' => ['required','regex:/^[0-9]{10,15}$/'],
            'email' => ['required','email','max:150',Rule::unique('users','email')->ignore($id)],
        ]);
        DB::table('users')->where('id',$id)->update($data + ['updated_at'=>now()]);
        return back()->with('success','Данные пользователя сохранены.');
    }

    public function toggleUser(int $id)
    {
        $this->checkAdmin();
        $user = DB::table('users')->where('id',$id)->first();
        abort_unless($user,404);
        abort_if($user->role === 'admin',403,'Нельзя блокировать администратора.');
        $blocked = !$user->is_blocked;
        DB::transaction(function () use ($id,$user,$blocked) {
            DB::table('users')->where('id',$id)->update(['is_blocked'=>$blocked,'updated_at'=>now()]);
            if ($user->role === 'executor') {
                DB::table('executor_profiles')->where('user_id',$id)->whereIn('moderation_status',['approved','blocked'])
                    ->update(['moderation_status'=>$blocked ? 'blocked' : 'approved']);
            }
            DB::table('notifications')->insert([
                'user_id'=>$id,'text'=>$blocked ? 'Ваш аккаунт заблокирован администратором.' : 'Ваш аккаунт разблокирован.',
                'is_read'=>false,'created_at'=>now(),
            ]);
        });
        return back()->with('success',$blocked ? 'Пользователь заблокирован.' : 'Пользователь разблокирован.');
    }

    public function requests(Request $request)
    {
        $this->checkAdmin();
        $query = DB::table('requests as r')->join('users as u','u.id','=','r.customer_id')
            ->join('categories as c','c.id','=','r.category_id')
            ->select('r.*','u.fio as customer_name','c.name as category')
            ->orderByDesc('r.created_at');
        foreach (['status','city'] as $field) if ($request->filled($field)) $query->where("r.$field",$request->query($field));
        if ($request->filled('category')) $query->where('r.category_id', $request->query('category'));
        if ($request->filled('customer')) $query->where('u.fio', 'like', '%'.$request->query('customer').'%');
        if ($request->filled('date')) $query->whereDate('r.created_at', $request->query('date'));
        $requests = $query->paginate(15)->withQueryString();
        $categories = DB::table('categories')->orderBy('name')->get();
        return view('admin.requests', compact('requests', 'categories'));
    }

    public function toggleRequest(int $id)
    {
        $this->checkAdmin();
        $request = DB::table('requests')->where('id',$id)->first();
        abort_unless($request,404);
        DB::table('requests')->where('id',$id)->update(['is_blocked'=>!$request->is_blocked]);
        return back()->with('success',$request->is_blocked ? 'Заявка разблокирована.' : 'Заявка заблокирована.');
    }

    public function categories()
    {
        $this->checkAdmin();
        $edit = request('edit') ? DB::table('categories')->where('id',request('edit'))->first() : null;
        $categories = DB::table('categories')->select('categories.*')
            ->selectSub(DB::table('subcategories')->whereColumn('category_id','categories.id')->selectRaw('COUNT(*)'),'subs')
            ->orderBy('name')->paginate(10)->withQueryString();
        return view('admin.categories', compact('edit','categories'));
    }

    public function saveCategory(Request $request)
    {
        $this->checkAdmin();
        $data = $request->validate(['id'=>['nullable','integer'],'name'=>['required','max:100'],'description'=>['nullable','max:255'],'is_active'=>['nullable','boolean'],'image'=>['nullable','image','mimes:jpg,jpeg,png,webp','max:5120']]);
        $values = ['name'=>$data['name'],'description'=>$data['description'] ?? null,'is_active'=>$request->boolean('is_active')];
        if ($request->hasFile('image')) $values['image'] = $request->file('image')->store('uploads/categories', 'public');
        if (!empty($data['id'])) DB::table('categories')->where('id',$data['id'])->update($values);
        else DB::table('categories')->insert($values);
        return redirect()->route('admin.categories')->with('success','Категория сохранена.');
    }

    public function toggleCategory(int $id)
    {
        $this->checkAdmin();
        $row = DB::table('categories')->where('id',$id)->first(); abort_unless($row,404);
        DB::table('categories')->where('id',$id)->update(['is_active'=>!$row->is_active]);
        return back()->with('success','Статус категории изменён.');
    }

    public function deleteCategory(int $id)
    {
        $this->checkAdmin();
        $related = DB::table('subcategories')->where('category_id',$id)->count() + DB::table('requests')->where('category_id',$id)->count();
        if ($related) {
            DB::table('categories')->where('id',$id)->update(['is_active'=>false]);
            return back()->with('success','У категории есть связанные записи. Она деактивирована.');
        }
        DB::table('categories')->where('id',$id)->delete();
        return back()->with('success','Категория удалена.');
    }

    public function subcategories()
    {
        $this->checkAdmin();
        $edit = request('edit') ? DB::table('subcategories')->where('id',request('edit'))->first() : null;
        $categories = DB::table('categories')->orderBy('name')->get();
        $items = DB::table('subcategories as s')->join('categories as c','c.id','=','s.category_id')
            ->select('s.*','c.name as category')->orderBy('c.name')->orderBy('s.name')->paginate(10)->withQueryString();
        return view('admin.subcategories', compact('edit','categories','items'));
    }

    public function saveSubcategory(Request $request)
    {
        $this->checkAdmin();
        $data = $request->validate(['id'=>['nullable','integer'],'category_id'=>['required','exists:categories,id'],'name'=>['required','max:100'],'description'=>['nullable','max:255']]);
        $values = ['category_id'=>$data['category_id'],'name'=>$data['name'],'description'=>$data['description'] ?? null,'is_active'=>$request->boolean('is_active')];
        if (!empty($data['id'])) DB::table('subcategories')->where('id',$data['id'])->update($values);
        else DB::table('subcategories')->insert($values);
        return redirect()->route('admin.subcategories')->with('success','Подкатегория сохранена.');
    }

    public function toggleSubcategory(int $id)
    {
        $this->checkAdmin();
        $row=DB::table('subcategories')->where('id',$id)->first();abort_unless($row,404);
        DB::table('subcategories')->where('id',$id)->update(['is_active'=>!$row->is_active]);
        return back()->with('success','Статус подкатегории изменён.');
    }

    public function deleteSubcategory(int $id)
    {
        $this->checkAdmin();
        $related = DB::table('services')->where('subcategory_id',$id)->count()+DB::table('requests')->where('subcategory_id',$id)->count();
        if ($related) {
            DB::table('subcategories')->where('id',$id)->update(['is_active'=>false]);
            return back()->with('success','Подкатегория связана с данными и была деактивирована.');
        }
        DB::table('subcategories')->where('id',$id)->delete();
        return back()->with('success','Подкатегория удалена.');
    }

    public function services()
    {
        $this->checkAdmin();
        $edit = request('edit') ? DB::table('services')->where('id',request('edit'))->first() : null;
        $subcategories = DB::table('subcategories as s')->join('categories as c','c.id','=','s.category_id')
            ->select('s.id','s.name','c.name as category')->orderBy('c.name')->orderBy('s.name')->get();
        $items = DB::table('services as sv')->join('subcategories as s','s.id','=','sv.subcategory_id')
            ->join('categories as c','c.id','=','s.category_id')
            ->select('sv.*','s.name as subcategory','c.name as category')->orderBy('c.name')->orderBy('s.name')->orderBy('sv.name')
            ->paginate(10)->withQueryString();
        return view('admin.services', compact('edit','subcategories','items'));
    }

    public function saveService(Request $request)
    {
        $this->checkAdmin();
        $data=$request->validate(['id'=>['nullable','integer'],'subcategory_id'=>['required','exists:subcategories,id'],'name'=>['required','max:150'],'description'=>['nullable','max:500']]);
        $values=['subcategory_id'=>$data['subcategory_id'],'name'=>$data['name'],'description'=>$data['description'] ?? null,'is_active'=>$request->boolean('is_active')];
        if (!empty($data['id'])) DB::table('services')->where('id',$data['id'])->update($values);
        else DB::table('services')->insert($values);
        return redirect()->route('admin.services')->with('success','Вид услуги сохранён.');
    }

    public function toggleService(int $id)
    {
        $this->checkAdmin();
        $row=DB::table('services')->where('id',$id)->first();abort_unless($row,404);
        DB::table('services')->where('id',$id)->update(['is_active'=>!$row->is_active]);
        return back()->with('success','Статус вида услуги изменён.');
    }

    public function contentModeration()
    {
        $this->checkAdmin();
        $services = DB::table('executor_services as es')
            ->join('users as u', 'u.id', '=', 'es.executor_id')
            ->join('services as s', 's.id', '=', 'es.service_id')
            ->where('es.moderation_status', 'pending')->where('es.is_deleted', false)
            ->select('es.id', 'es.description', 'es.min_price', 'es.unit', 'es.photo', 'u.fio', 's.name as service_name')
            ->orderBy('es.id')->paginate(10, ['*'], 'services_page');
        $portfolio = DB::table('portfolio as p')
            ->join('users as u', 'u.id', '=', 'p.executor_id')
            ->where('p.moderation_status', 'pending')
            ->select('p.id', 'p.title', 'p.photo', 'u.fio')
            ->orderBy('p.id')->paginate(10, ['*'], 'portfolio_page');
        return view('admin.content-moderation', compact('services', 'portfolio'));
    }

    public function updateContentModeration(Request $request, string $type, int $id)
    {
        $this->checkAdmin();
        abort_unless(in_array($type, ['service', 'portfolio'], true), 404);
        $data = $request->validate([
            'status' => ['required', Rule::in(['approved', 'rejected'])],
            'moderation_comment' => ['required_if:status,rejected', 'nullable', 'string', 'min:3', 'max:500'],
        ]);

        $table = $type === 'service' ? 'executor_services' : 'portfolio';
        $item = DB::table($table)->where('id', $id)->first();
        abort_unless($item, 404);
        if ($type === 'service' && $item->is_deleted) abort(404);

        DB::transaction(function () use ($table, $item, $data, $type, $id) {
            DB::table($table)->where('id', $id)->update([
                'moderation_status' => $data['status'],
                'moderation_comment' => $data['status'] === 'rejected' ? $data['moderation_comment'] : null,
            ]);
            $label = $type === 'service' ? 'Услуга' : 'Работа портфолио';
            $message = $data['status'] === 'approved'
                ? $label.' одобрена модератором и опубликована.'
                : $label.' отклонена модератором: '.$data['moderation_comment'];
            DB::table('notifications')->insert([
                'user_id' => $item->executor_id, 'text' => $message,
                'is_read' => false, 'created_at' => now(),
            ]);
        });

        return back()->with('success', 'Решение по материалу сохранено.');
    }

    public function feedback()
    {
        $this->checkAdmin();
        $messages = DB::table('feedback_messages')->orderByDesc('created_at')->paginate(15);
        return view('admin.feedback', compact('messages'));
    }

    public function reviews(Request $request)
    {
        $this->checkAdmin();
        $query = DB::table('reviews as r')->join('users as c', 'c.id', '=', 'r.customer_id')
            ->join('users as e', 'e.id', '=', 'r.executor_id')->join('requests as q', 'q.id', '=', 'r.request_id')
            ->select('r.*', 'c.fio as customer_name', 'e.fio as executor_name', 'q.title as request_title')->orderByDesc('r.created_at');
        if ($request->filled('rating')) $query->where('r.rating', $request->query('rating'));
        if ($request->filled('executor')) $query->where('e.fio', 'like', '%'.$request->query('executor').'%');
        if ($request->filled('date')) $query->whereDate('r.created_at', $request->query('date'));
        $reviews = $query->paginate(15)->withQueryString();
        return view('admin.reviews', compact('reviews'));
    }

    public function toggleReview(int $id)
    {
        $this->checkAdmin();
        $review = DB::table('reviews')->where('id', $id)->first();
        abort_unless($review, 404);
        $hidden = !$review->is_hidden;
        DB::table('reviews')->where('id', $id)->update(['is_hidden' => $hidden, 'hidden_reason' => $hidden ? 'Скрыт администратором' : null]);
        return back()->with('success', $hidden ? 'Отзыв скрыт.' : 'Отзыв восстановлен.');
    }

    public function tickets()
    {
        $this->checkAdmin();
        $tickets = DB::table('tickets as t')->join('users as u', 'u.id', '=', 't.user_id')
            ->select('t.*', 'u.fio')->orderByRaw("CASE t.status WHEN 'new' THEN 0 WHEN 'in_progress' THEN 1 ELSE 2 END")
            ->orderByDesc('t.created_at')->paginate(15);
        return view('admin.tickets', compact('tickets'));
    }

    public function ticket(int $id)
    {
        $this->checkAdmin();
        $ticket = DB::table('tickets as t')->join('users as u', 'u.id', '=', 't.user_id')
            ->where('t.id', $id)->select('t.*', 'u.fio')->first();
        abort_unless($ticket, 404);
        $messages = DB::table('ticket_messages as m')->join('users as u', 'u.id', '=', 'm.user_id')
            ->where('m.ticket_id', $id)->select('m.*', 'u.fio', 'u.role')->orderBy('m.id')->get();
        return view('admin.ticket-show', compact('ticket', 'messages'));
    }

    public function answerTicket(Request $request, int $id)
    {
        $this->checkAdmin();
        $ticket = DB::table('tickets')->where('id', $id)->first();
        abort_unless($ticket, 404);
        $data = $request->validate(['message' => 'required|string|min:2|max:5000', 'status' => ['required', Rule::in(['new', 'in_progress', 'waiting_user', 'solved', 'closed'])]]);
        DB::table('ticket_messages')->insert(['ticket_id' => $id, 'user_id' => auth()->id(), 'message' => $data['message'], 'created_at' => now()]);
        DB::table('tickets')->where('id', $id)->update(['status' => $data['status']]);
        DB::table('notifications')->insert(['user_id' => $ticket->user_id, 'text' => 'Администратор ответил на обращение №'.$id.'.', 'is_read' => false, 'created_at' => now()]);
        return back()->with('success', 'Ответ отправлен.');
    }

}
