<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class RequestPhoto extends Model {
    public $timestamps = false;
    protected $fillable = ['request_id','photo'];
}