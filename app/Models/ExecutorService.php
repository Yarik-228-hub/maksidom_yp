<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ExecutorService extends Model {
    public $timestamps = false;
    protected $fillable = ['executor_id','service_id','description','min_price','unit','photo','is_deleted','created_at'];
    protected function casts(): array { return ['min_price'=>'decimal:2','is_deleted'=>'boolean','created_at'=>'datetime']; }
}