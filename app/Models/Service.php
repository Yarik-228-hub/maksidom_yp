<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class Service extends Model {
    public $timestamps = false;
    protected $fillable = ['subcategory_id','name','description','is_active'];
    protected function casts(): array { return ['is_active'=>'boolean']; }
    public function subcategory(): BelongsTo { return $this->belongsTo(Subcategory::class); }
}