<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ContaBancaria extends Model
{
    protected $table = 'contas_bancarias';

    protected $fillable = [
        'convenio_id',
        'banco',
        'agencia',
        'conta',
        'operacao',
        'tipo',        // CONVENIO | CONTRAPARTIDA | OUTRA
        'favorecido',
        'cpf_cnpj',
        'padrao',      // bool
    ];

    protected $casts = [
        'padrao' => 'boolean',
    ];

    # -------------------------
    # Relacionamentos
    # -------------------------
    public function convenio(): BelongsTo
    {
        return $this->belongsTo(Convenio::class);
    }

    public function financeiros(): HasMany
    {
        // lançamentos que apontam para esta conta (FK: conta_bancaria_id)
        return $this->hasMany(ConvenioFinanceiro::class, 'conta_bancaria_id');
    }

    # -------------------------
    # Scopes úteis
    # -------------------------
    public function scopeDoConvenio($q, int $convenioId)
    {
        return $q->where('convenio_id', $convenioId);
    }

    public function scopePadrao($q)
    {
        return $q->where('padrao', true);
    }

    public function scopeDoTipo($q, string $tipo)
    {
        return $q->where('tipo', strtoupper($tipo));
    }

    # -------------------------
    # Acessores / Helpers
    # -------------------------
    public function getRotuloAttribute(): string
    {
        $partes = array_filter([
            $this->banco,
            $this->agencia ? 'Ag. '.$this->agencia : null,
            $this->conta   ? 'C/C '.$this->conta : null,
            $this->operacao ? 'Op. '.$this->operacao : null,
        ]);

        return implode(' • ', $partes) ?: 'Conta';
    }

    public function getCpfCnpjMascaradoAttribute(): ?string
    {
        if (!$this->cpf_cnpj) return null;
        $digits = preg_replace('/\D+/', '', $this->cpf_cnpj);

        if (strlen($digits) === 11) { // CPF
            return preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', $digits);
        }
        if (strlen($digits) === 14) { // CNPJ
            return preg_replace('/(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})/', '$1.$2.$3/$4-$5', $digits);
        }
        return $this->cpf_cnpj;
    }
}
