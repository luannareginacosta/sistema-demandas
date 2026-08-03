<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DemandaChecklist extends Model
{
    protected $table = 'demanda_checklists';
    protected $fillable = ['demanda_id','item','feito'];

    protected $casts = [
        'feito' => 'boolean',
    ];

    public function demanda()
    {
        return $this->belongsTo(Demanda::class, 'demanda_id');
    }
}
