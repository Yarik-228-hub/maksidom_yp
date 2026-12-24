<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class StatusHistory extends Model {
    public $timestamps = false;
    protected $fillable = ['request_id','old_status','new_status','changed_by','comment','created_at'];
    protected function casts(): array { return ['created_at'=>'datetime']; }
}