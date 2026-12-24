<?php
namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;

class User extends Authenticatable
{
    use HasFactory;
    protected $fillable = ['fio', 'login', 'phone', 'email', 'password_hash', 'role', 'is_blocked'];
    protected $hidden = ['password_hash', 'remember_token'];

    protected function casts(): array
    {
        return ['is_blocked' => 'boolean'];
    }

    public function getAuthPassword(): string
    {
        return (string) $this->password_hash;
    }

    public function executorProfile(): HasOne
    {
        return $this->hasOne(ExecutorProfile::class, 'user_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(UserNotification::class, 'user_id');
    }
}
