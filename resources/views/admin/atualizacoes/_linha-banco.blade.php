{{-- Uma mudanca no banco, no formulario do Controle de atualizacoes. $i: numero da linha, $b: dados. --}}
<div class="atv-linha">
    <select name="banco[{{ $i }}][acao]" class="form-select" aria-label="Mudança">
        @foreach(\App\Models\Atualizacoes\AtualizacaoBanco::ACOES as $chave => $acao)
            <option value="{{ $chave }}" @selected(($b['acao'] ?? 'colunas_novas') === $chave)>{{ $acao['rotulo'] }}</option>
        @endforeach
    </select>
    <input type="text" name="banco[{{ $i }}][tabela]" value="{{ $b['tabela'] ?? '' }}" class="form-control" maxlength="64" placeholder="tabela" data-foco aria-label="Tabela">
    <input type="text" name="banco[{{ $i }}][itens]" value="{{ $b['itens'] ?? '' }}" class="form-control" placeholder="colunas ou índices, separados por vírgula" aria-label="Colunas ou índices">
    <input type="text" name="banco[{{ $i }}][descricao]" value="{{ $b['descricao'] ?? '' }}" class="form-control" maxlength="255" placeholder="Para que serve" aria-label="Descrição">
    <input type="text" name="banco[{{ $i }}][arquivo_sql]" value="{{ $b['arquivo_sql'] ?? '' }}" class="form-control" maxlength="255" placeholder="database/sql/arquivo.sql" aria-label="Arquivo SQL" title="Arquivo SQL">
    <input type="date" name="banco[{{ $i }}][aplicado_em]" value="{{ $b['aplicado_em'] ?? '' }}" class="form-control" aria-label="Aplicado em" title="Aplicado no banco em (para alteração e dados)">
    <div class="atv-linha-acoes">
        <button type="button" class="btn btn-light btn-sm" data-duplicar title="Duplicar"><i class="ri-file-copy-line"></i></button>
        <button type="button" class="btn btn-light btn-sm" data-remover title="Remover"><i class="ri-close-line"></i></button>
    </div>
</div>
