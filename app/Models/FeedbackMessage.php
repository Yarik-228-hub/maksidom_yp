<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class FeedbackMessage extends Model {
    public $timestamps = false;
    protected $fillable = ['user_id','name','email','subject','message','created_at'];
}