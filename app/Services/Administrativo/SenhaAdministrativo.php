<?php

namespace App\Services\Administrativo;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * Senha da area administrativa (bases dos municipios, Central de Atualizacoes e Cobrancas).
 *
 * E uma senha so do administrativo, separada do login: so quem souber entra, mesmo sendo Master.
 * Fica como hash na tabela sgd_configuracoes (chave administrativo.senha). Quem define a primeira
 * vez e quem tem acesso ao servidor (php artisan sgd:senha-administrativo); depois da para trocar
 * dentro da area, com a senha atual.
 *
 * Depois da senha certa, a area fica liberada nesta sessao por 30 minutos sem uso (cada pagina
 * aberta renova). Sair do sistema ou clicar em "Bloquear" fecha na hora.
 */
class SenhaAdministrativo
{
    public const TABELA = 'sgd_configuracoes';

    public const CHAVE = 'administrativo.senha';

    /** Chave da sessao com o horario (timestamp) ate quando a area esta liberada. */
    public const SESSAO = 'administrativo_ate';

    public const MINUTOS = 30;

    public const MINIMO = 8;

    /** A tabela existe (o SQL ja rodou neste banco)? */
    public function instalado(): bool
    {
        return Schema::hasTable(self::TABELA);
    }

    public function definida(): bool
    {
        return $this->registro()?->valor !== null && $this->registro()->valor !== '';
    }

    /** Dia e hora da ultima troca (ou da definicao). */
    public function alteradaEm(): ?Carbon
    {
        $r = $this->registro();

        return $r && $r->updated_at ? Carbon::parse($r->updated_at) : null;
    }

    public function confere(string $senha): bool
    {
        $hash = $this->registro()?->valor;

        return $hash !== null && $hash !== '' && Hash::check($senha, $hash);
    }

    public function definir(string $senha, ?int $userId = null): void
    {
        $dados = ['valor' => Hash::make($senha), 'user_id' => $userId, 'updated_at' => now()];
        $existe = DB::table(self::TABELA)->where('chave', self::CHAVE)->exists();
        $existe
            ? DB::table(self::TABELA)->where('chave', self::CHAVE)->update($dados)
            : DB::table(self::TABELA)->insert($dados + ['chave' => self::CHAVE, 'created_at' => now()]);
        $this->cache = null;
    }

    public function liberado(): bool
    {
        return (int) session(self::SESSAO, 0) > now()->timestamp;
    }

    /** Libera (ou renova) por mais 30 minutos nesta sessao. */
    public function liberar(): void
    {
        session([self::SESSAO => now()->addMinutes(self::MINUTOS)->timestamp]);
    }

    public function bloquear(): void
    {
        session()->forget(self::SESSAO);
    }

    /** Ate quando esta liberado (para mostrar na tela). */
    public function liberadoAte(): ?Carbon
    {
        return $this->liberado() ? Carbon::createFromTimestamp((int) session(self::SESSAO), config('app.timezone')) : null;
    }

    private ?object $cache = null;

    private function registro(): ?object
    {
        if ($this->cache === null && $this->instalado()) {
            $this->cache = DB::table(self::TABELA)->where('chave', self::CHAVE)->first() ?: null;
        }

        return $this->cache;
    }
}
