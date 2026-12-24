<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class TicketMessage extends Model {
    public $timestamps = false;
    protected $fillable = ['ticket_id','user_id','message','created_at'];
}