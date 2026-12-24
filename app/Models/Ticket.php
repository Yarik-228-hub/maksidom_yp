<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Ticket extends Model {
    public $timestamps = false;
    protected $fillable = ['user_id','request_id','subject','description','status','created_at'];
}