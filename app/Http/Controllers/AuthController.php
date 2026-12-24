<?php
namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    public function showRegister()
    {
        if (Auth::check()) return redirect()->route('cabinet');
        $categories = DB::table('categories')->where('is_active', true)->orderBy('name')->get();
        return view('auth.register', compact('categories'));
    }

    public function register(Request $request)
    {
        if (Auth::check()) return redirect()->route('cabinet');

        $data = $request->validate([
            'fio' => ['required','string','max:150','regex:/^[А-Яа-яЁё\\s\\-]+$/u'],
            'login' => ['required','string','max:50','regex:/^[A-Za-z0-9-]+$/','unique:users,login'],
            'phone' => ['required','regex:/^[0-9]{10,15}$/'],
            'email' => ['required','email','max:150','unique:users,email'],
            'password' => ['required','string','min:6','confirmed'],
            'role' => ['required', Rule::in(['customer','executor'])],
            'rules' => ['accepted'],
            'organization' => ['nullable','string','max:150'],
            'city' => ['required_if:role,executor','nullable','string','max:100'],
            'main_category_id' => ['required_if:role,executor','nullable','exists:categories,id'],
        ], [
            'fio.regex' => 'ФИО: только кириллица, пробел и тире.',
            'login.regex' => 'Логин может содержать латиницу, цифры и тире.',
            'phone.regex' => 'Телефон должен содержать от 10 до 15 цифр.',
            'password.confirmed' => 'Пароли не совпадают.',
            'rules.accepted' => 'Необходимо согласиться с правилами платформы.',
            'city.required_if' => 'Укажите город.',
            'main_category_id.required_if' => 'Выберите основную категорию услуг.',
        ]);

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'fio' => $data['fio'],
                'login' => $data['login'],
                'phone' => $data['phone'],
                'email' => $data['email'],
                'password_hash' => Hash::make($data['password']),
                'role' => $data['role'],
                'is_blocked' => false,
            ]);

            if ($data['role'] === 'executor') {
                DB::table('executor_profiles')->insert([
                    'user_id' => $user->id,
                    'organization' => $data['organization'] ?? null,
                    'city' => $data['city'],
                    'main_category_id' => $data['main_category_id'] ?? null,
                    'moderation_status' => 'draft',
                ]);
                DB::table('notifications')->insert([
                    'user_id' => $user->id,
                    'text' => 'Добро пожаловать в МастерДом! Заполните профиль и отправьте его на модерацию.',
                    'is_read' => false,
                    'created_at' => now(),
                ]);
            } else {
                DB::table('notifications')->insert([
                    'user_id' => $user->id,
                    'text' => 'Добро пожаловать в МастерДом!',
                    'is_read' => false,
                    'created_at' => now(),
                ]);
            }

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('cabinet')->with('success', 'Регистрация прошла успешно!');
    }

    public function showLogin()
    {
        if (Auth::check()) return redirect()->route('cabinet');
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'login' => ['required','string'],
            'password' => ['required','string'],
        ]);

        $user = User::where('login', $credentials['login'])->first();

        if (!$user || !Hash::check($credentials['password'], $user->password_hash)) {
            return back()->withErrors(['login' => 'Неверный логин или пароль.'])->onlyInput('login');
        }

        if ($user->is_blocked) {
            return back()->withErrors(['login' => 'Аккаунт заблокирован. Обратитесь в поддержку.'])->onlyInput('login');
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('cabinet'))->with('success', 'Вы вошли в систему!');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('home')->with('success', 'Вы вышли из системы.');
    }
}
