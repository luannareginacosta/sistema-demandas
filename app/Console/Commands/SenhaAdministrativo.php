<?php

namespace App\Console\Commands;

use App\Services\Administrativo\SenhaAdministrativo as Senha;
use Illuminate\Console\Command;

/**
 * Define (ou troca) a senha da area administrativa, pelo servidor. A senha nao aparece na tela e
 * fica no banco so como hash. Precisa do SQL database/sql/2026-11-26-administrativo.sql.
 */
class SenhaAdministrativo extends Command
{
    protected $signature = 'sgd:senha-administrativo';

    protected $description = 'Define ou troca a senha da área administrativa (bases, Central de Atualizações e Cobranças)';

    public function handle(Senha $senha): int
    {
        if (!$senha->instalado()) {
            $this->error('Falta rodar no banco o database/sql/2026-11-26-administrativo.sql.');

            return self::FAILURE;
        }
        $this->line($senha->definida() ? 'A senha do administrativo já existe: a nova substitui a atual.' : 'Definindo a senha do administrativo.');

        $nova = (string) $this->secret('Nova senha do administrativo (pelo menos ' . Senha::MINIMO . ' caracteres)');
        if (mb_strlen($nova) < Senha::MINIMO) {
            $this->error('A senha precisa de pelo menos ' . Senha::MINIMO . ' caracteres. Nada mudou.');

            return self::FAILURE;
        }
        if ((string) $this->secret('Repita a senha') !== $nova) {
            $this->error('As duas senhas não são iguais. Nada mudou.');

            return self::FAILURE;
        }
        $senha->definir($nova);
        $this->info('Senha do administrativo definida. Ela vale para todos os usuários Master.');

        return self::SUCCESS;
    }
}
