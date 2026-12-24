<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Offer extends Model {
    public $timestamps = false;
    protected $fillable = ['request_id','executor_id','price','days','description','comment','status','created_at'];
    protected function casts(): array { return ['price'=>'decimal:2','created_at'=>'datetime']; }
}