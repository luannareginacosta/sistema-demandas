{{-- Uma tela no formulario do Controle de atualizacoes. $i: numero da linha, $t: dados.
     feito_em (escondido, no fim para nao mudar a grade): dia e hora em que a tela ficou pronta. --}}
<div class="atv-linha">
    <input type="text" name="telas[{{ $i }}][nome]" value="{{ $t['nome'] ?? '' }}" class="form-control" maxlength="150" placeholder="Nome da tela" data-foco aria-label="Tela">
    <input type="text" name="telas[{{ $i }}][endereco]" value="{{ $t['endereco'] ?? '' }}" class="form-control" maxlength="255" placeholder="/endereco-da-tela" aria-label="Endereço">
    <input type="text" name="telas[{{ $i }}][arquivo]" value="{{ $t['arquivo'] ?? '' }}" class="form-control atv-campo-arquivo" maxlength="255" placeholder="resources/views/...blade.php" aria-label="Arquivo da tela">
    <select name="telas[{{ $i }}][tipo]" class="form-select" aria-label="Criada do zero, algo novo ou ajuste">
        @foreach(\App\Models\Atualizacoes\AtualizacaoTela::TIPOS as $chave => $tipo)
            <option value="{{ $chave }}" @selected(($t['tipo'] ?? 'nova') === $chave)>{{ $tipo['rotulo'] }}</option>
        @endforeach
    </select>
    <div class="atv-linha-acoes">
        <button type="button" class="btn btn-light btn-sm" data-duplicar title="Duplicar"><i class="ri-file-copy-line"></i></button>
        <button type="button" class="btn btn-light btn-sm" data-remover title="Remover"><i class="ri-close-line"></i></button>
    </div>
    <input type="hidden" name="telas[{{ $i }}][feito_em]" value="{{ $t['feito_em'] ?? '' }}">
</div>
