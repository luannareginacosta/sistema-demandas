{{-- Um relatorio numa tela, no formulario do Controle de atualizacoes. $i: numero da linha, $rel: dados.
     Em duas linhas: relatorio, arquivo, formato e tipo | tela onde aparece e endereco.
     feito_em (escondido, no fim para nao mudar a grade): dia e hora em que ficou pronto. --}}
<div class="atv-linha">
    <input type="text" name="relatorios[{{ $i }}][nome]" value="{{ $rel['nome'] ?? '' }}" class="form-control" maxlength="150" placeholder="Nome do relatório" data-foco aria-label="Relatório">
    <input type="text" name="relatorios[{{ $i }}][arquivo]" value="{{ $rel['arquivo'] ?? '' }}" class="form-control atv-campo-arquivo" maxlength="255" placeholder="Arquivo que gera o relatório (ex.: app/Exports/...)" aria-label="Arquivo do relatório">
    <input type="text" name="relatorios[{{ $i }}][tela]" value="{{ $rel['tela'] ?? '' }}" class="form-control" maxlength="255" placeholder="Tela onde aparece (ex.: Listagem de faturas · Pagas)" aria-label="Tela onde aparece">
    <input type="text" name="relatorios[{{ $i }}][endereco]" value="{{ $rel['endereco'] ?? '' }}" class="form-control" maxlength="255" placeholder="/endereco/pdf" aria-label="Endereço">
    <select name="relatorios[{{ $i }}][formato]" class="form-select" aria-label="Formato">
        @foreach(\App\Models\Atualizacoes\AtualizacaoRelatorio::FORMATOS as $chave => $nome)
            <option value="{{ $chave }}" @selected(($rel['formato'] ?? 'pdf') === $chave)>{{ $nome }}</option>
        @endforeach
    </select>
    <select name="relatorios[{{ $i }}][tipo]" class="form-select" aria-label="Criado do zero, algo novo ou ajuste">
        @foreach(\App\Models\Atualizacoes\AtualizacaoRelatorio::TIPOS as $chave => $tipo)
            <option value="{{ $chave }}" @selected(($rel['tipo'] ?? 'novo') === $chave)>{{ $tipo['rotulo'] }}</option>
        @endforeach
    </select>
    <div class="atv-linha-acoes">
        <button type="button" class="btn btn-light btn-sm" data-duplicar title="Duplicar"><i class="ri-file-copy-line"></i></button>
        <button type="button" class="btn btn-light btn-sm" data-remover title="Remover"><i class="ri-close-line"></i></button>
    </div>
    <input type="hidden" name="relatorios[{{ $i }}][feito_em]" value="{{ $rel['feito_em'] ?? '' }}">
</div>
