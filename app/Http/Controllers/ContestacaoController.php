<?php

namespace App\Http\Controllers;

use App\Models\Contestacao;
use App\Models\ContestacaoAndamento;
use App\Models\Fatura;
use App\Models\FaturaEnergia; // << ADICIONE ESTA LINHA
use App\Models\TributoIndividual;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class ContestacaoController extends Controller
{
    public function index(Request $request)
    {
       $q = Contestacao::query()
           ->when($request->filled('fatura_id'), fn($b)=>$b->where('fatura_id',$request->fatura_id))
           ->latest('id')
           ->paginate(20)
           ->withQueryString();

       return view('contestacoes.index', ['itens' => $q]);
    }
public function create(Request $request)
{
    $preselecionada = $request->input('fatura') ?? $request->input('fatura_id');

    $faturasA = \App\Models\FaturaEnergia::orderByDesc('data_vencimento')->limit(200)->get();
    $faturasB = \App\Models\Fatura::orderByDesc('data_vencimento')->limit(200)->get();

    return view('contestacoes.create', compact('faturasA','faturasB','preselecionada'));
}
public function store(Request $request)
{
    // se vier sem VTipo no body, tenta pela query ?vtipo
    $vtipoInput = strtoupper((string)($request->input('VTipo', '') ?: $request->query('vtipo')));
    if ($vtipoInput) $request->merge(['VTipo' => $vtipoInput]);

    $data = $request->validate([
        'VTipo'     => ['required','in:A,B'],
        'fatura_id' => ['required','integer'],
        'titulo'    => ['required','string','min:3','max:180'],
        'descricao' => ['required','string','min:5'],
                'nomedestinario' => ['required','string','min:5'],

    ]);

    // valida existência conforme tipo
    if ($data['VTipo'] === 'A') {
        abort_unless(\App\Models\FaturaEnergia::whereKey($data['fatura_id'])->exists(), 422, 'Fatura (Grupo A) não encontrada.');
    } else {
        abort_unless(\App\Models\Fatura::whereKey($data['fatura_id'])->exists(), 422, 'Fatura (Grupo B) não encontrada.');
    }

    // 🔽 Escolha UMA das políticas abaixo:

    // (A) SALVAR TEXTO PURO (sem HTML)
    $plain = $data['descricao'];
    // tira fences e marcação
    $plain = preg_replace('/```[\s\S]*?```/m', '', $plain);
    // troca <br> por \n e remove <p>
    $plain = preg_replace('/<br\s*\/?>/i', "\n", $plain);
    $plain = preg_replace('/<\/p>\s*<p>/i', "\n\n", $plain);
    $plain = strip_tags($plain);
    // normaliza espaços/linhas
    $plain = str_replace(["\r\n","\r"], "\n", $plain);
    $plain = preg_replace("/[ \t]+\n/", "\n", $plain);
    $plain = trim($plain);
    $data['descricao'] = $plain;

    // (B) — se preferir manter HTML minimal, comente o bloco (A) e use um sanitizador leve.

    $contestacao = Contestacao::create($data);

    ContestacaoAndamento::create([
        'contestacao_id' => $contestacao->id,
        'status'         => 'cadastrada',
        'descricao'      => 'Abertura da contestação.',
        'responsavel_id' => auth()->id(),
    ]);

    return redirect()->route('contestacoes.show', $contestacao)
                     ->with('success','Contestação criada com sucesso!');
}

    public function show(Contestacao $contestacao)
    {
        return view('contestacoes.show', compact('contestacao'));
    }
public function melhorarCritica(Request $request)
{
    $data = $request->validate([
        'fatura_id' => ['required','integer'],
        'descricao' => ['required','string','min:5'], // <- AQUI
    ]);

    $apiKey  = config('services.openrouter.key') ?? env('OPENROUTER_API_KEY');
    $baseUrl = rtrim(env('OPENROUTER_BASE_URL', 'https://openrouter.ai/api/v1'), '/');
    $model   = env('OPENROUTER_MODEL', 'deepseek/deepseek-r1-0528-qwen3-8b:free');

    if (!$apiKey) {
        return response()->json(['erro'=>true,'mensagem'=>'OPENROUTER_API_KEY não configurada.'], 500);
    }

    $system = <<<SYS
Você é um redator técnico em PT-BR.
Melhore a redação do texto fornecido mantendo TODA a informação original.
NÃO use HTML, NÃO use markdown, NÃO adicione códigos, NÃO invente dados.
Saída: texto puro, claro e objetivo. Quebre em linhas apenas se necessário.
SYS;

    $user = "Texto para melhorar (texto puro):\n\n".$data['descricao'];

    try {
        $resp = \Illuminate\Support\Facades\Http::withHeaders([
                'Authorization' => 'Bearer '.$apiKey,
                'HTTP-Referer'  => url('/'),
                'X-Title'       => config('app.name'),
            ])->timeout(20)->post($baseUrl.'/chat/completions', [
                'model' => $model,
                'messages' => [
                    ['role'=>'system','content'=>$system],
                    ['role'=>'user','content'=>$user],
                ],
                'temperature' => 0.2,
                'max_tokens'  => 600,
            ]);

        if (!$resp->ok()) {
            $msg = $resp->json('error.message') ?? 'Falha na chamada à OpenRouter.';
            return response()->json(['erro'=>true,'mensagem'=>$msg], 502);
        }

        $texto = $resp->json('choices.0.message.content', '');
        if (!$texto) return response()->json(['erro'=>true,'mensagem'=>'Resposta vazia da IA.'], 502);

        // sanitiza texto puro
        $texto = preg_replace('/```[\s\S]*?```/m', '', $texto);
        $texto = str_replace(["\r\n","\r"], "\n", $texto);
        $texto = trim($texto);

        return response()->json(['descricao_melhorada' => $texto]); // <- AQUI
    } catch (\Throwable $e) {
        return response()->json(['erro'=>true,'mensagem'=>$e->getMessage()], 500);
    }
}

    public function destroy(Contestacao $contestacao)
    {
        try {
            // Opcional: deletar andamentos vinculados antes se não houver onDelete('cascade') na migration
            $contestacao->andamentos()->delete();

            $contestacao->delete();

            return redirect()->route('contestacoes.index')
                ->with('success', 'Contestação excluída com sucesso!');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Erro ao excluir contestação: ' . $e->getMessage());
        }
    }

    }
