<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ServiceRequest extends Model {
    protected $table = 'requests';
    public $timestamps = false;
    protected $fillable = ['customer_id','title','category_id','subcategory_id','description','city','address','date_start','date_end','budget_min','budget_max','status','is_blocked','created_at'];
    protected function casts(): array { return ['date_start'=>'date','date_end'=>'date','created_at'=>'datetime','is_blocked'=>'boolean']; }
}