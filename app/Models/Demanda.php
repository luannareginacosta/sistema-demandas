<?php

namespace App\Models;

use App\Traits\BelongsToCliente;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Carbon;

class Demanda extends Model
{
    use HasFactory, BelongsToCliente;

    protected $table = 'demandas';

    protected $fillable = [
        'titulo',
        'descricao',
        'setor_id',
        'responsavel_id',
        'solicitante_id',
        'user_id',
        'data_inicio',
        'data_fim',
        'qtde_dias',
        'protocolo',
        'status',
        'categoria_id',
        'endereco',
        'vtipo',
        'secretaria_id',
        'obs',
        'cliente_id',
        'latitude',
        'longitude',
        'geocoded_at',
        'geocode_status',


    ];

    protected $casts = [
        'data_inicio' => 'date',
        'data_fim'    => 'date',
        'latitude'    => 'float',
        'longitude'   => 'float',
        'geocoded_at' => 'datetime',
    ];

    // helpers
    public static array $statuses = ['pendente','standby','encaminhado','concluido'];

    public function atualizarQtdeDias(): void
    {
        $ini = $this->data_inicio ? Carbon::parse($this->data_inicio) : null;
        if (!$ini) { 
            $this->qtde_dias = 0; 
            return; 
        }

        $end = $this->data_fim ? Carbon::parse($this->data_fim) : now();
        $this->qtde_dias = $ini->diffInDays($end);
    }

    // ==== RELACIONAMENTOS ====
    public function setor()        { return $this->belongsTo(Setor::class, 'setor_id'); }
    public function responsavel()  { return $this->belongsTo(User::class, 'responsavel_id'); }
    public function solicitante()  { return $this->belongsTo(Solicitante::class, 'solicitante_id'); }
    public function criador()      { return $this->belongsTo(User::class, 'user_id'); }
    public function categoria()    { return $this->belongsTo(Categoria::class, 'categoria_id'); }
    public function historicos()   { return $this->hasMany(DemandaHistorico::class, 'demanda_id')->latest(); }
    public function checklists()   { return $this->hasMany(DemandaChecklist::class, 'demanda_id'); }
    public function arquivos()     { return $this->hasMany(DemandaArquivo::class, 'demanda_id'); }
    public function secretaria()
{
    return $this->belongsTo(Secretaria::class);
}
}
