<?php

namespace App\Imports;

use App\Models\Demanda;
use App\Models\Setor;
use App\Models\Categoria;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithBatchInserts;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Illuminate\Support\Collection;

class DemandasImport implements ToCollection, WithHeadingRow, WithChunkReading, WithBatchInserts
{
    /**
     * Podemos injetar o user_id e um gerador de protocolo (opcional)
     */
    public function __construct(
        protected ?int $userId = null,
        protected ?\Closure $protocoloFn = null
    ) {
        $this->userId = $this->userId ?: Auth::id();
    }

    public array $stats = ['inseridas' => 0, 'puladas' => 0, 'erros' => []];

    public function collection(Collection $rows)
    {
        foreach ($rows as $i => $row) {
            try {
                // Com WithHeadingRow, as chaves já vêm "slugadas":
                // data_de_abertura, tipo_de_servico, endereco, status, setor_responsavel
                $dataRaw   = trim((string)($row['data_de_abertura'] ?? ''));
                $tipo      = trim((string)($row['tipo_de_servico'] ?? ''));
                $endereco  = trim((string)($row['endereco'] ?? ''));
                $statusTxt = trim((string)($row['status'] ?? ''));
                $setorNome = trim((string)($row['setor_responsavel'] ?? ''));

                // pula linha totalmente vazia
                if ($dataRaw === '' && $tipo === '' && $endereco === '' && $statusTxt === '' && $setorNome === '') {
                    continue;
                }

                // DATA: pode vir com quebra de linha ("28/10/2025\nConcluído em...") ou como serial do Excel
                $dataToken = preg_split('/\R+/', $dataRaw)[0] ?? $dataRaw; // pega só a 1ª linha
                $dataInicio = null;

                if ($dataToken !== '') {
                    if (is_numeric($dataToken)) {
                        // serial Excel
                        $dataInicio = ExcelDate::excelToDateTimeObject((float)$dataToken)->format('Y-m-d');
                    } else {
                        try {
                            $dataInicio = Carbon::createFromFormat('d/m/Y', $dataToken)->format('Y-m-d');
                        } catch (\Throwable $e) {
                            $dataInicio = Carbon::parse($dataToken)->format('Y-m-d');
                        }
                    }
                }

                // STATUS -> pendente|encaminhado|standby|concluido
                $stNorm = Str::lower(Str::ascii($statusTxt));
                $status = 'pendente';
                if (Str::contains($stNorm, 'conclu')) {
                    $status = 'concluido';
                } elseif (Str::contains($stNorm, ['andamento','encaminh'])) {
                    $status = 'encaminhado';
                } elseif (Str::contains($stNorm, ['standby','pausa','suspens'])) {
                    $status = 'standby';
                }

                // CATEGORIA = TIPO DE SERVIÇO (cria se não existir)
                $categoria = null;
                if ($tipo !== '') {
                    $categoria = Categoria::firstOrCreate(
                        ['descricao' => $tipo],
                        ['descricao' => $tipo]
                    );
                }

                // SETOR (cria se não existir)
                $setor = null;
                if ($setorNome !== '') {
                    $setor = Setor::firstOrCreate(
                        ['nome' => $setorNome],
                        ['sigla' => Str::upper(Str::substr($setorNome, 0, 5))]
                    );
                }

                // Título (tipo + endereço)
                $titulo = $tipo !== '' ? $tipo : 'Demanda';
                if ($endereco !== '') $titulo .= ' - '.$endereco;
                $titulo = Str::limit($titulo, 255);

                // Protocolo
                $protocolo = $this->protocoloFn
                    ? ($this->protocoloFn)()
                    : $this->gerarProtocoloFallback();

                // Cria a demanda
                Demanda::create([
                    'titulo'         => $titulo,
                    'descricao'      => null,
                    'setor_id'       => $setor?->id,
                    'responsavel_id' => null,
                    'solicitante_id' => null,
                    'user_id'        => $this->userId,
                    'data_inicio'    => $dataInicio,
                    'data_fim'       => null,
                    'qtde_dias'      => null,
                    'protocolo'      => $protocolo,
                    'status'         => $status,
                    'categoria_id'   => $categoria?->id,
                    'endereco'       => $endereco ?: null,
                ]);

                $this->stats['inseridas']++;
            } catch (\Throwable $e) {
                $this->stats['puladas']++;
                // +2 porque WithHeadingRow remove cabeçalho (linha 1) e $i é base 0
                $linhaPlanilha = $i + 2;
                $this->stats['erros'][] = "Linha {$linhaPlanilha}: ".$e->getMessage();
            }
        }
    }

    // Processa em pedaços para economizar memória
    public function chunkSize(): int
    {
        return 500;
    }

    public function batchSize(): int
    {
        return 200;
    }

    private function gerarProtocoloFallback(): string
    {
        // AAAAMMDD + 6 dígitos aleatórios (ou adapte ao seu padrão)
        return now()->format('Ymd').'-'.str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }
}
