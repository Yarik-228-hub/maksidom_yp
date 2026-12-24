<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class CabinetController extends Controller
{
    public function index()
    {
        $this->checkUser();
        $user = Auth::user();
        if ($user->role === 'admin') return redirect()->route('admin.dashboard');
        if ($user->role === 'customer') return redirect()->route('cabinet.customer');
        if ($user->role === 'executor') return redirect()->route('cabinet.executor');
        abort(403);
    }

    public function customer(\Illuminate\Http\Request $request)
    {
        $this->checkUser('customer');
        $user = Auth::user();
        $stats = [
            'Всего заявок' => DB::table('requests')->where('customer_id', $user->id)->count(),
            'Открытых' => DB::table('requests')->where('customer_id', $user->id)->where('status', 'open')->count(),
            'Завершённых' => DB::table('requests')->where('customer_id', $user->id)->where('status', 'completed')->count(),
            'Уведомлений' => DB::table('notifications')->where('user_id', $user->id)->where('is_read', false)->count(),
        ];
        $requestList = DB::table('requests as r')->leftJoin('categories as c', 'c.id', '=', 'r.category_id')->where('r.customer_id', $user->id)->select('r.*', 'c.name as category');
        if ($request->filled('status')) $requestList->where('r.status', $request->query('status'));
        $requests = $requestList->orderByDesc('r.created_at')->paginate(8)->withQueryString();
        return view('cabinet.customer', compact('user', 'stats', 'requests'));
    }

    public function updateAccount(Request $request)
    {
        $this->checkUser();
        $user = Auth::user();
        abort_unless(in_array($user->role, ['customer', 'executor'], true), 403);
        abort_if($user->is_blocked, 403, 'Аккаунт заблокирован. Изменение данных недоступно.');

        $data = $request->validate([
            'fio' => ['required', 'max:150', 'regex:/^[А-Яа-яЁё\\s\\-]+$/u'],
            'phone' => ['required', 'regex:/^[0-9]{10,15}$/'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'current_password' => ['nullable', 'required_with:new_password'],
            'new_password' => ['nullable', 'min:6', 'same:new_password_repeat'],
            'new_password_repeat' => ['nullable', 'required_with:new_password'],
        ]);

        if (!empty($data['new_password']) && !Hash::check($data['current_password'] ?? '', $user->password_hash)) {
            return back()->withErrors(['current_password' => 'Текущий пароль указан неверно.'])->withInput();
        }

        $updates = [
            'fio' => $data['fio'],
            'phone' => $data['phone'],
            'email' => $data['email'],
            'updated_at' => now(),
        ];
        if (!empty($data['new_password'])) {
            $updates['password_hash'] = Hash::make($data['new_password']);
        }
        DB::table('users')->where('id', $user->id)->update($updates);

        return back()->with('success', 'Личные данные аккаунта сохранены.');
    }

    public function updateCustomer(Request $request)
    {
        $this->checkUser('customer');
        $user = Auth::user();
        abort_if($user->is_blocked, 403, 'Аккаунт заблокирован. Изменение данных недоступно.');

        $data = $request->validate([
            'fio' => ['required','max:150','regex:/^[А-Яа-яЁё\\s\\-]+$/u'],
            'phone' => ['required','regex:/^[0-9]{10,15}$/'],
            'email' => ['required','email','max:150',Rule::unique('users','email')->ignore($user->id)],
            'current_password' => ['nullable','required_with:new_password'],
            'new_password' => ['nullable','min:6','same:new_password_repeat'],
            'new_password_repeat' => ['nullable','required_with:new_password'],
        ]);
        if (!empty($data['new_password'])) {
            if (!Hash::check($data['current_password'] ?? '', $user->password_hash)) {
                return back()->withErrors(['current_password' => 'Текущий пароль указан неверно.'])->withInput();
            }
        }

        DB::table('users')->where('id', $user->id)->update([
            'fio' => $data['fio'], 'phone' => $data['phone'], 'email' => $data['email'],
            'password_hash' => !empty($data['new_password']) ? Hash::make($data['new_password']) : $user->password_hash,
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Личные данные сохранены.');
    }

    public function executor()
    {
        $this->checkUser('executor');
        $user = Auth::user();
        $profile = DB::table('executor_profiles')->where('user_id', $user->id)->first();
        $categories = DB::table('categories')->where('is_active', true)->orderBy('name')->get();
        $allServices = DB::table('services as s')->join('subcategories as sc', 'sc.id', '=', 's.subcategory_id')->join('categories as c', 'c.id', '=', 'sc.category_id')->where('s.is_active', true)->where('sc.is_active', true)->where('c.is_active', true)->select('s.id', 's.name', 'c.name as category')->orderBy('s.name')->get();
        $portfolio = DB::table('portfolio')->where('executor_id', $user->id)->orderByDesc('created_at')->get();
        $services = DB::table('executor_services as es')->join('services as s', 's.id', '=', 'es.service_id')
            ->where('es.executor_id', $user->id)->where('es.is_deleted', false)
            ->select('es.*','s.name as service_name')->orderBy('es.id')->get();
        $openRequests = DB::table('requests as r')->join('categories as c', 'c.id', '=', 'r.category_id')
            ->where('r.status', 'open')->where('r.is_blocked', false)
            ->whereExists(function ($query) use ($user) {
                $query->selectRaw('1')->from('executor_services as es')->join('services as s', 's.id', '=', 'es.service_id')->join('subcategories as sc', 'sc.id', '=', 's.subcategory_id')
                    ->where('es.executor_id', $user->id)->where('es.is_deleted', false)->where('es.moderation_status', 'approved')->whereColumn('sc.category_id', 'r.category_id');
            })->select('r.*', 'c.name as category')->orderByDesc('r.created_at')->paginate(8);
        $orders = DB::table('requests as r')->join('offers as o', 'o.request_id', '=', 'r.id')->where('o.executor_id', $user->id)->where('o.status', 'accepted')->select('r.*')->orderByDesc('r.created_at')->get();
        $statuses = [
            'draft' => 'Черновик', 'pending' => 'На модерации', 'approved' => 'Одобрен',
            'rejected' => 'Отклонён', 'blocked' => 'Заблокирован',
        ];
        return view('cabinet.executor', compact('user', 'profile', 'categories', 'services', 'statuses', 'allServices', 'portfolio', 'openRequests', 'orders'));
    }

    public function updateExecutor(Request $request)
    {
        $this->checkUser('executor');
        $user = Auth::user();
        abort_if($user->is_blocked, 403, 'Аккаунт заблокирован. Изменение данных недоступно.');

        $profile = DB::table('executor_profiles')->where('user_id', $user->id)->first();
        abort_unless($profile, 404);

        $data = $request->validate([
            'organization' => ['nullable','max:150'],
            'city' => ['required','max:100'],
            'contacts' => ['nullable','max:255'],
            'description' => ['nullable','string','max:5000'],
            'main_category_id' => ['nullable','exists:categories,id'],
            'photo' => ['nullable','image','mimes:jpg,jpeg,png,webp','max:5120'],
            'action' => ['nullable', Rule::in(['save','submit'])],
        ]);
        $submit = ($data['action'] ?? 'save') === 'submit';
        if ($submit) {
            $request->validate([
                'description' => ['required','string','min:30','max:5000'],
                'contacts' => ['required','max:255'],
            ]);
        }
        if ($profile->moderation_status === 'blocked') {
            return back()->withErrors(['profile' => 'Деятельность приостановлена администратором.']);
        }

        $photo = $profile->photo;
        if ($request->hasFile('photo')) {
            if ($photo) Storage::disk('public')->delete($photo);
            $photo = $request->file('photo')->store('uploads/profiles', 'public');
        }

        DB::table('executor_profiles')->where('user_id', $user->id)->update([
            'organization' => $data['organization'] ?? null,
            'city' => $data['city'],
            'main_category_id' => $data['main_category_id'] ?? null,
            'contacts' => $data['contacts'] ?? null,
            'description' => $data['description'] ?? null,
            'photo' => $photo,
            'moderation_status' => $submit && in_array($profile->moderation_status, ['draft','rejected'], true) ? 'pending' : $profile->moderation_status,
            'moderation_comment' => $submit ? null : $profile->moderation_comment,
        ]);

        if ($submit && in_array($profile->moderation_status, ['draft','rejected'], true)) {
            DB::table('notifications')->insert([
                'user_id' => $user->id, 'text' => 'Ваш профиль отправлен на модерацию.',
                'is_read' => false, 'created_at' => now(),
            ]);
            DB::table('users')->where('role','admin')->get()->each(function ($admin) use ($user) {
                DB::table('notifications')->insert([
                    'user_id' => $admin->id, 'text' => 'Исполнитель '.$user->fio.' отправил профиль на модерацию.',
                    'is_read' => false, 'created_at' => now(),
                ]);
            });
        }

        return back()->with('success', $submit ? 'Профиль сохранён и отправлен на модерацию.' : 'Профиль сохранён.');
    }
}
