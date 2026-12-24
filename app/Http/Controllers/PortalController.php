<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PortalController extends Controller
{
    private function notice(int $userId, string $text): void
    {
        DB::table('notifications')->insert([
            'user_id' => $userId, 'text' => $text, 'is_read' => false, 'created_at' => now()
        ]);
    }

    public function createRequest()
    {
        $this->checkUser('customer');
        $categories = DB::table('categories')->where('is_active', true)->orderBy('name')->get();
        $subcategories = DB::table('subcategories')->where('is_active', true)->orderBy('name')->get();
        return view('portal.request-form', compact('categories', 'subcategories'));
    }

    public function storeRequest(Request $request)
    {
        $this->checkUser('customer');
        $data = $request->validate([
            'title' => 'required|string|max:150', 'category_id' => 'required|exists:categories,id',
            'subcategory_id' => 'nullable|exists:subcategories,id', 'description' => 'required|string|min:10',
            'city' => 'required|string|max:100', 'address' => 'required|string|max:255',
            'date_start' => 'required|date|after_or_equal:today', 'date_end' => 'nullable|date|after_or_equal:date_start',
            'budget_min' => 'nullable|numeric|min:0', 'budget_max' => 'nullable|numeric|min:0',
            'photos.*' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120'
        ]);
        if (!DB::table('categories')->where('id', $data['category_id'])->where('is_active', true)->exists()) return back()->withErrors(['category_id' => 'Эта категория сейчас недоступна.'])->withInput();
        if (!empty($data['subcategory_id']) && !DB::table('subcategories')->where('id', $data['subcategory_id'])->where('category_id', $data['category_id'])->where('is_active', true)->exists()) {
            return back()->withErrors(['subcategory_id' => 'Выбранная подкатегория не относится к этой категории.'])->withInput();
        }
        if ($request->filled('budget_min') && $request->filled('budget_max') && $data['budget_min'] > $data['budget_max']) {
            return back()->withErrors(['budget_min' => 'Минимальный бюджет не может быть больше максимального.'])->withInput();
        }
        $id = DB::table('requests')->insertGetId([
            'customer_id' => Auth::id(), 'title' => $data['title'], 'category_id' => $data['category_id'],
            'subcategory_id' => $data['subcategory_id'] ?? null, 'description' => $data['description'],
            'city' => $data['city'], 'address' => $data['address'], 'date_start' => $data['date_start'],
            'date_end' => $data['date_end'] ?? null, 'budget_min' => $data['budget_min'] ?? null,
            'budget_max' => $data['budget_max'] ?? null, 'status' => 'open', 'is_blocked' => false, 'created_at' => now()
        ]);
        if ($request->hasFile('photos')) {
            foreach ($request->file('photos') as $photo) {
                $path = $photo->store('uploads/requests', 'public');
                DB::table('request_photos')->insert(['request_id' => $id, 'photo' => $path]);
            }
        }
        DB::table('status_history')->insert(['request_id' => $id, 'old_status' => null, 'new_status' => 'open', 'changed_by' => Auth::id(), 'comment' => 'Заявка создана', 'created_at' => now()]);
        return redirect()->route('requests.show', $id)->with('success', 'Заявка опубликована.');
    }

    public function showRequest(int $id)
    {
        $this->checkUser();
        $row = DB::table('requests as r')->join('categories as c', 'c.id', '=', 'r.category_id')
            ->leftJoin('subcategories as s', 's.id', '=', 'r.subcategory_id')
            ->join('users as u', 'u.id', '=', 'r.customer_id')
            ->where('r.id', $id)->select('r.*', 'c.name as category', 's.name as subcategory', 'u.fio as customer_name')->first();
        abort_unless($row, 404);
        $isCustomer = $row->customer_id == Auth::id();
        $offer = DB::table('offers')->where('request_id', $id)->where('executor_id', Auth::id())->first();
        if (!$isCustomer && Auth::user()->role !== 'admin' && Auth::user()->role !== 'executor') abort(403);
        if (!$isCustomer && $row->is_blocked) abort(404);
        $offers = DB::table('offers as o')->join('users as u', 'u.id', '=', 'o.executor_id')
            ->leftJoin('executor_profiles as p', 'p.user_id', '=', 'u.id')->where('o.request_id', $id)
            ->select('o.*', 'u.fio', 'p.city', 'p.photo')->orderBy('o.price')->get();
        $photos = DB::table('request_photos')->where('request_id', $id)->get();
        $stages = DB::table('order_stages')->where('request_id', $id)->orderBy('id')->get();
        $history = DB::table('status_history')->where('request_id', $id)->orderByDesc('id')->get();
        $accepted = $offers->firstWhere('status', 'accepted');
        $hasReview = DB::table('reviews')->where('request_id', $id)->exists();
        return view('portal.request-show', compact('row', 'isCustomer', 'offer', 'offers', 'photos', 'stages', 'history', 'accepted', 'hasReview'));
    }

    public function editRequest(int $id)
    {
        $this->checkUser('customer');
        $row = DB::table('requests')->where('id', $id)->where('customer_id', Auth::id())->first();
        abort_unless($row && in_array($row->status, ['open', 'choosing'], true) && !DB::table('offers')->where('request_id', $id)->where('status', 'accepted')->exists(), 404);
        $categories = DB::table('categories')->where('is_active', true)->orderBy('name')->get();
        $subcategories = DB::table('subcategories')->where('is_active', true)->orderBy('name')->get();
        return view('portal.request-form', compact('row', 'categories', 'subcategories'));
    }

    public function updateRequest(Request $request, int $id)
    {
        $this->checkUser('customer');
        $row = DB::table('requests')->where('id', $id)->where('customer_id', Auth::id())->first();
        abort_unless($row && in_array($row->status, ['open', 'choosing'], true) && !DB::table('offers')->where('request_id', $id)->where('status', 'accepted')->exists(), 404);
        $data = $request->validate([
            'title' => 'required|string|max:150', 'category_id' => 'required|exists:categories,id',
            'subcategory_id' => 'nullable|exists:subcategories,id', 'description' => 'required|string|min:10',
            'city' => 'required|string|max:100', 'address' => 'required|string|max:255',
            'date_start' => 'required|date', 'date_end' => 'nullable|date|after_or_equal:date_start',
            'budget_min' => 'nullable|numeric|min:0', 'budget_max' => 'nullable|numeric|min:0'
        ]);
        if (!DB::table('categories')->where('id', $data['category_id'])->where('is_active', true)->exists()) return back()->withErrors(['category_id' => 'Эта категория сейчас недоступна.'])->withInput();
        if (!empty($data['subcategory_id']) && !DB::table('subcategories')->where('id', $data['subcategory_id'])->where('category_id', $data['category_id'])->where('is_active', true)->exists()) return back()->withErrors(['subcategory_id' => 'Выбранная подкатегория не относится к этой категории.'])->withInput();
        if ($request->filled('budget_min') && $request->filled('budget_max') && $data['budget_min'] > $data['budget_max']) return back()->withErrors(['budget_min' => 'Проверьте диапазон бюджета.'])->withInput();
        DB::table('requests')->where('id', $id)->update($data);
        return redirect()->route('requests.show', $id)->with('success', 'Заявка обновлена.');
    }

    public function cancelRequest(int $id)
    {
        $this->checkUser('customer');
        $row = DB::table('requests')->where('id', $id)->where('customer_id', Auth::id())->first();
        abort_unless($row && in_array($row->status, ['open', 'choosing'], true), 403);
        DB::table('requests')->where('id', $id)->update(['status' => 'cancelled']);
        DB::table('status_history')->insert(['request_id' => $id, 'old_status' => $row->status, 'new_status' => 'cancelled', 'changed_by' => Auth::id(), 'comment' => 'Заявка отменена заказчиком', 'created_at' => now()]);
        return back()->with('success', 'Заявка отменена.');
    }

    public function storeOffer(Request $request, int $id)
    {
        $this->checkUser('executor');
        $profile = DB::table('executor_profiles')->where('user_id', Auth::id())->first();
        if (!$profile || $profile->moderation_status !== 'approved') return back()->withErrors(['offer' => 'Отправлять предложения могут только одобренные исполнители.']);
        $row = DB::table('requests')->where('id', $id)->whereIn('status', ['open', 'choosing'])->where('is_blocked', false)->first();
        abort_unless($row, 404);
        $matching = DB::table('executor_services as es')->join('services as s', 's.id', '=', 'es.service_id')->join('subcategories as sc', 'sc.id', '=', 's.subcategory_id')
            ->where('es.executor_id', Auth::id())->where('es.is_deleted', false)->where('sc.category_id', $row->category_id)
            ->when($row->subcategory_id, function ($q) use ($row) { $q->where('s.subcategory_id', $row->subcategory_id); })->exists();
        if (!$matching) return back()->withErrors(['offer' => 'Добавьте подходящую услугу в свой профиль, чтобы откликнуться.']);
        $data = $request->validate(['price' => 'required|numeric|min:1', 'days' => 'required|integer|min:1|max:365', 'description' => 'required|string|min:10', 'comment' => 'nullable|string|max:500']);
        $old = DB::table('offers')->where('request_id', $id)->where('executor_id', Auth::id())->whereIn('status', ['pending', 'accepted'])->first();
        if ($old) return back()->withErrors(['offer' => 'У вас уже есть активное предложение по этой заявке.']);
        DB::table('offers')->insert($data + ['request_id' => $id, 'executor_id' => Auth::id(), 'status' => 'pending', 'created_at' => now()]);
        if ($row->status === 'open') {
            DB::table('requests')->where('id', $id)->update(['status' => 'choosing']);
            DB::table('status_history')->insert(['request_id' => $id, 'old_status' => 'open', 'new_status' => 'choosing', 'changed_by' => Auth::id(), 'comment' => 'Поступило первое предложение', 'created_at' => now()]);
        }
        $this->notice($row->customer_id, 'По вашей заявке «'.$row->title.'» поступило новое предложение.');
        return back()->with('success', 'Предложение отправлено заказчику.');
    }

    public function saveOffer(Request $request, int $id)
    {
        $this->checkUser('executor');
        $offer = DB::table('offers')->where('id', $id)->where('executor_id', Auth::id())->where('status', 'pending')->first();
        abort_unless($offer, 404);
        $data = $request->validate(['price' => 'required|numeric|min:1', 'days' => 'required|integer|min:1|max:365', 'description' => 'required|string|min:10', 'comment' => 'nullable|string|max:500']);
        DB::table('offers')->where('id', $id)->update($data);
        return back()->with('success', 'Предложение изменено.');
    }

    public function withdrawOffer(int $id)
    {
        $this->checkUser('executor');
        $offer = DB::table('offers')->where('id', $id)->where('executor_id', Auth::id())->where('status', 'pending')->first();
        abort_unless($offer, 404);
        DB::table('offers')->where('id', $id)->update(['status' => 'withdrawn']);
        return back()->with('success', 'Предложение отозвано.');
    }

    public function acceptOffer(int $id)
    {
        $this->checkUser('customer');
        DB::transaction(function () use ($id) {
            $offer = DB::table('offers')->where('id', $id)->lockForUpdate()->first();
            abort_unless($offer, 404);
            $row = DB::table('requests')->where('id', $offer->request_id)->lockForUpdate()->first();
            abort_unless($row && $row->customer_id == Auth::id() && in_array($row->status, ['open', 'choosing'], true), 403);
            $already = DB::table('offers')->where('request_id', $row->id)->where('status', 'accepted')->exists();
            abort_if($already, 409, 'По заявке уже выбран исполнитель.');
            DB::table('offers')->where('request_id', $row->id)->where('id', '!=', $id)->where('status', 'pending')->update(['status' => 'rejected']);
            DB::table('offers')->where('id', $id)->update(['status' => 'accepted']);
            DB::table('requests')->where('id', $row->id)->update(['status' => 'in_progress']);
            DB::table('status_history')->insert(['request_id' => $row->id, 'old_status' => 'open', 'new_status' => 'in_progress', 'changed_by' => Auth::id(), 'comment' => 'Заказчик выбрал исполнителя', 'created_at' => now()]);
            $this->notice($offer->executor_id, 'Ваше предложение принято. Заказ перешёл в работу.');
            $otherIds = DB::table('offers')->where('request_id', $row->id)->where('status', 'rejected')->pluck('executor_id');
            foreach ($otherIds as $otherId) $this->notice($otherId, 'Заказчик выбрал другого исполнителя.');
        });
        return back()->with('success', 'Исполнитель выбран.');
    }

    public function storeStage(Request $request, int $id)
    {
        $this->checkUser('executor');
        $offer = DB::table('offers')->where('request_id', $id)->where('executor_id', Auth::id())->where('status', 'accepted')->first();
        $order = DB::table('requests')->where('id', $id)->where('status', 'in_progress')->first();
        abort_unless($offer && $order, 403);
        $data = $request->validate(['title' => 'required|string|max:150', 'description' => 'nullable|string|max:500', 'planned_date' => 'required|date', 'price' => 'required|numeric|min:0.01']);
        $sum = DB::table('order_stages')->where('request_id', $id)->sum('price');
        if ($sum + $data['price'] > $offer->price) return back()->withErrors(['price' => 'Сумма этапов не должна превышать цену предложения.']);
        DB::table('order_stages')->insert($data + ['request_id' => $id, 'status' => 'planned']);
        DB::table('status_history')->insert(['request_id' => $id, 'old_status' => null, 'new_status' => 'stage_created', 'changed_by' => Auth::id(), 'comment' => 'Создан этап: '.$data['title'], 'created_at' => now()]);
        $customer = DB::table('requests')->where('id', $id)->value('customer_id');
        $this->notice($customer, 'Исполнитель добавил этап работ.');
        return back()->with('success', 'Этап добавлен.');
    }

    public function updateStage(Request $request, int $id)
    {
        $this->checkUser('executor');
        $stage = DB::table('order_stages as s')->join('offers as o', 'o.request_id', '=', 's.request_id')->join('requests as r', 'r.id', '=', 's.request_id')->where('s.id', $id)->where('o.executor_id', Auth::id())->where('o.status', 'accepted')->where('r.status', 'in_progress')->select('s.*')->first();
        abort_unless($stage, 404);
        $data = $request->validate(['planned_date' => 'required|date', 'status' => ['required', Rule::in(['planned', 'submitted'])], 'return_reason' => 'nullable|string|max:500', 'result_photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120']);
        $photo = $stage->result_photo;
        if ($request->hasFile('result_photo')) $photo = $request->file('result_photo')->store('uploads/stages', 'public');
        DB::table('order_stages')->where('id', $id)->update(['planned_date' => $data['planned_date'], 'status' => $data['status'], 'return_reason' => $data['return_reason'] ?? null, 'result_photo' => $photo, 'actual_date' => $data['status'] === 'submitted' ? now()->toDateString() : $stage->actual_date]);
        DB::table('status_history')->insert(['request_id' => $stage->request_id, 'old_status' => $stage->status, 'new_status' => $data['status'], 'changed_by' => Auth::id(), 'comment' => 'Изменён этап: '.$stage->title, 'created_at' => now()]);
        $customer = DB::table('requests')->where('id', $stage->request_id)->value('customer_id');
        $this->notice($customer, 'Исполнитель обновил этап «'.$stage->title.'».');
        return back()->with('success', 'Этап обновлён.');
    }

    public function reviewStage(Request $request, int $id)
    {
        $this->checkUser('customer');
        $stage = DB::table('order_stages as s')->join('requests as r', 'r.id', '=', 's.request_id')
            ->where('s.id', $id)->where('r.customer_id', Auth::id())->where('s.status', 'submitted')
            ->select('s.*', 'r.id as request_id', 'r.customer_id')->first();
        abort_unless($stage, 404);
        $data = $request->validate([
            'decision' => ['required', Rule::in(['done', 'planned'])],
            'return_reason' => 'nullable|string|max:500'
        ]);
        if ($data['decision'] === 'planned' && empty($data['return_reason'])) {
            return back()->withErrors(['return_reason' => 'Укажите, что нужно исправить.']);
        }
        DB::table('order_stages')->where('id', $id)->update([
            'status' => $data['decision'],
            'return_reason' => $data['decision'] === 'planned' ? $data['return_reason'] : null
        ]);
        DB::table('status_history')->insert(['request_id' => $stage->request_id, 'old_status' => 'submitted', 'new_status' => $data['decision'], 'changed_by' => Auth::id(), 'comment' => 'Решение по этапу '.$stage->title, 'created_at' => now()]);
        $executorId = DB::table('offers')->where('request_id', $stage->request_id)->where('status', 'accepted')->value('executor_id');
        $message = $data['decision'] === 'done' ? 'Заказчик подтвердил этап «'.$stage->title.'».' : 'Этап «'.$stage->title.'» возвращён на доработку: '.$data['return_reason'];
        $this->notice($executorId, $message);
        return back()->with('success', 'Решение по этапу сохранено.');
    }

    public function sendOrderForReview(int $id)
    {
        $this->checkUser('executor');
        $offer = DB::table('offers')->where('request_id', $id)->where('executor_id', Auth::id())->where('status', 'accepted')->first();
        $order = DB::table('requests')->where('id', $id)->where('status', 'in_progress')->first();
        abort_unless($offer && $order, 403);
        $stages = DB::table('order_stages')->where('request_id', $id);
        if (!$stages->exists()) return back()->withErrors(['stages' => 'Сначала создайте хотя бы один этап.']);
        $sum = DB::table('order_stages')->where('request_id', $id)->sum('price');
        if (abs($sum - $offer->price) > 0.01) return back()->withErrors(['stages' => 'Сумма этапов должна равняться стоимости принятого предложения.']);
        if (DB::table('order_stages')->where('request_id', $id)->where('status', '!=', 'done')->exists()) return back()->withErrors(['stages' => 'Сначала завершите все этапы.']);
        DB::table('requests')->where('id', $id)->update(['status' => 'review']);
        DB::table('status_history')->insert(['request_id' => $id, 'old_status' => 'in_progress', 'new_status' => 'review', 'changed_by' => Auth::id(), 'comment' => 'Заказ отправлен на проверку', 'created_at' => now()]);
        $customer = DB::table('requests')->where('id', $id)->value('customer_id');
        $this->notice($customer, 'Заказ отправлен на итоговую проверку.');
        return back()->with('success', 'Заказ отправлен заказчику на проверку.');
    }

    public function completeOrder(int $id)
    {
        $this->checkUser('customer');
        $row = DB::table('requests')->where('id', $id)->where('customer_id', Auth::id())->where('status', 'review')->first();
        abort_unless($row, 404);
        DB::table('requests')->where('id', $id)->update(['status' => 'completed']);
        DB::table('status_history')->insert(['request_id' => $id, 'old_status' => 'review', 'new_status' => 'completed', 'changed_by' => Auth::id(), 'comment' => 'Заказ принят заказчиком', 'created_at' => now()]);
        $executorId = DB::table('offers')->where('request_id', $id)->where('status', 'accepted')->value('executor_id');
        $this->notice($executorId, 'Заказ подтверждён и завершён.');
        return back()->with('success', 'Заказ завершён. Теперь можно оставить отзыв.');
    }

    public function storeReview(Request $request, int $id)
    {
        $this->checkUser('customer');
        $row = DB::table('requests')->where('id', $id)->where('customer_id', Auth::id())->where('status', 'completed')->first();
        abort_unless($row, 404);
        $data = $request->validate(['rating' => 'required|integer|min:1|max:5', 'comment' => 'required|string|min:5|max:2000']);
        $executorId = DB::table('offers')->where('request_id', $id)->where('status', 'accepted')->value('executor_id');
        DB::table('reviews')->insert($data + ['request_id' => $id, 'customer_id' => Auth::id(), 'executor_id' => $executorId, 'is_hidden' => false, 'created_at' => now()]);
        $this->notice($executorId, 'Заказчик оставил новый отзыв о вашей работе.');
        return back()->with('success', 'Спасибо за отзыв!');
    }

    public function storeExecutorService(Request $request)
    {
        $this->checkUser('executor');
        $data = $request->validate(['service_id' => 'required|exists:services,id', 'description' => 'nullable|string|max:500', 'min_price' => 'required|numeric|min:0', 'unit' => 'required|string|max:30', 'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120']);
        if (!DB::table('services as s')->join('subcategories as sc', 'sc.id', '=', 's.subcategory_id')->join('categories as c', 'c.id', '=', 'sc.category_id')->where('s.id', $data['service_id'])->where('s.is_active', true)->where('sc.is_active', true)->where('c.is_active', true)->exists()) return back()->withErrors(['service_id' => 'Выбранный вид услуги неактивен.']);
        $photo = $request->hasFile('photo') ? $request->file('photo')->store('uploads/services', 'public') : null;
        unset($data['photo']);
        $exists = DB::table('executor_services')->where('executor_id', Auth::id())->where('service_id', $data['service_id'])->where('is_deleted', false)->exists();
        if ($exists) return back()->withErrors(['service_id' => 'Эта услуга уже добавлена.']);
        DB::table('executor_services')->insert($data + ['executor_id' => Auth::id(), 'photo' => $photo, 'is_deleted' => false, 'created_at' => now()]);
        return back()->with('success', 'Услуга добавлена в профиль.');
    }

    public function storePortfolio(Request $request)
    {
        $this->checkUser('executor');
        $data = $request->validate(['title' => 'required|string|max:150', 'photo' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120']);
        $photo = $request->file('photo')->store('uploads/portfolio', 'public');
        DB::table('portfolio')->insert(['executor_id' => Auth::id(), 'title' => $data['title'], 'photo' => $photo, 'created_at' => now()]);
        return back()->with('success', 'Работа добавлена в портфолио.');
    }

    public function tickets()
    {
        $this->checkUser();
        $tickets = DB::table('tickets')->where('user_id', Auth::id())->orderByDesc('created_at')->paginate(10);
        return view('portal.tickets', compact('tickets'));
    }

    public function storeTicket(Request $request)
    {
        $this->checkUser();
        $data = $request->validate(['subject' => 'required|string|max:150', 'description' => 'required|string|min:10|max:5000', 'request_id' => 'nullable|exists:requests,id']);
        $id = DB::table('tickets')->insertGetId($data + ['user_id' => Auth::id(), 'status' => 'new', 'created_at' => now()]);
        DB::table('ticket_messages')->insert(['ticket_id' => $id, 'user_id' => Auth::id(), 'message' => $data['description'], 'created_at' => now()]);
        return redirect()->route('tickets.show', $id)->with('success', 'Обращение создано.');
    }

    public function showTicket(int $id)
    {
        $this->checkUser();
        $ticket = DB::table('tickets')->where('id', $id)->where('user_id', Auth::id())->first();
        abort_unless($ticket, 404);
        $messages = DB::table('ticket_messages as m')->join('users as u', 'u.id', '=', 'm.user_id')->where('m.ticket_id', $id)->select('m.*', 'u.fio', 'u.role')->orderBy('m.id')->get();
        return view('portal.ticket-show', compact('ticket', 'messages'));
    }

    public function replyTicket(Request $request, int $id)
    {
        $this->checkUser();
        $ticket = DB::table('tickets')->where('id', $id)->where('user_id', Auth::id())->whereNotIn('status', ['closed'])->first();
        abort_unless($ticket, 404);
        $data = $request->validate(['message' => 'required|string|min:2|max:5000']);
        DB::table('ticket_messages')->insert(['ticket_id' => $id, 'user_id' => Auth::id(), 'message' => $data['message'], 'created_at' => now()]);
        DB::table('tickets')->where('id', $id)->update(['status' => 'new']);
        foreach (DB::table('users')->where('role', 'admin')->pluck('id') as $adminId) $this->notice($adminId, 'Новое сообщение в обращении №'.$id.'.');
        return back()->with('success', 'Сообщение отправлено.');
    }
}
