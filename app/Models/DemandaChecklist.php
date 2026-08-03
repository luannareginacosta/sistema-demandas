<?php
namespace App\Models;

use App\Traits\BelongsToCliente;
use Illuminate\Database\Eloquent\Model;

class DemandaChecklist extends Model
{
    use BelongsToCliente;

    protected $table = 'demanda_checklists';
    protected $fillable = ['demanda_id','item','feito','cliente_id'];

    protected $casts = [
        'feito' => 'boolean',
    ];

    public function demanda()
    {
        return $this->belongsTo(Demanda::class, 'demanda_id');
    }
}
