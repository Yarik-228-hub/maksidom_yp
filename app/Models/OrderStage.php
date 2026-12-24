<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class OrderStage extends Model {
    public $timestamps = false;
    protected $fillable = ['request_id','title','description','planned_date','actual_date','price','status','result_photo','return_reason'];
    protected function casts(): array { return ['planned_date'=>'date','actual_date'=>'date','price'=>'decimal:2']; }
}