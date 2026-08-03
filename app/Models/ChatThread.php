<?php

namespace App\Models;

use App\Traits\BelongsToCliente;
use Illuminate\Database\Eloquent\Model;

class ChatThread extends Model
{
  use BelongsToCliente;
  protected $fillable = ['cliente_id'];
  public function users(){ return $this->belongsToMany(User::class, 'chat_thread_users')->withTimestamps()->withPivot('last_read_at'); }
  public function messages(){ return $this->hasMany(ChatMessage::class); }
  public function scopeBetween($q, $a, $b) {
    return $q->whereHas('users', fn($qq)=>$qq->where('users.id',$a))
             ->whereHas('users', fn($qq)=>$qq->where('users.id',$b));
  }

  public function thread(){ return $this->belongsTo(ChatThread::class,'chat_thread_id'); }

}
