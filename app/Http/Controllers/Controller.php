<?php
namespace App\Http\Controllers;

use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\Auth;

class Controller extends BaseController
{
    protected function checkUser(string $role = ''): void
    {
        if (!Auth::check()) {
            abort(403, 'Сначала войдите в аккаунт.');
        }

        if (Auth::user()->is_blocked) {
            abort(403, 'Аккаунт заблокирован.');
        }

        if ($role !== '' && Auth::user()->role !== $role) {
            abort(403, 'Недостаточно прав.');
        }
    }

    protected function checkAdmin(): void
    {
        if (!Auth::check() || Auth::user()->role !== 'admin') {
            abort(403, 'Доступ разрешён только администратору.');
        }
    }
}
