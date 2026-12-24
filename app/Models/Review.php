<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Review extends Model {
    public $timestamps = false;
    protected $fillable = ['request_id','customer_id','executor_id','rating','comment','is_hidden','hidden_reason','created_at'];
    protected function casts(): array { return ['is_hidden'=>'boolean','created_at'=>'datetime']; }
}