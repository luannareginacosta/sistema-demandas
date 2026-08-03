<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChecklistItem extends Model
{
    protected $table = 'checklist_itens';
    protected $fillable = ['checklist_id','titulo','feito','ordem'];
    protected $casts = ['feito' => 'boolean'];

    public function checklist() {
        return $this->belongsTo(Checklist::class);
    }
}
