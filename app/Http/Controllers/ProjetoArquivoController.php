<?php

namespace App\Http\Controllers;

use App\Models\ArquivoProjeto;
use App\Models\Projeto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProjetoArquivoController extends Controller
{
public function index(Request $request, Projeto $projeto)
{
    $query = $projeto->arquivos()->latest();

    // se vier ?tag=Projeto na URL, aplica o filtro
    if ($request->filled('tag')) {
        $query->where('tag', $request->tag);
    }

    $arquivos = $query->get();

    return view('projetos.arquivos.index', compact('projeto', 'arquivos'));
}

    public function create(Projeto $projeto)
    {
        // Tela única que também será usada para editar (quando $arquivo existir)
        $arquivo = null;
        return view('projetos.arquivos.create', compact('projeto', 'arquivo'));
    }

  public function store(Request $request, Projeto $projeto)
{
    $data = $request->validate([
        'arquivos'   => 'required|array',
        'arquivos.*' => 'file|max:5120',
        'descricao'  => 'nullable|string|max:255',
        'tag'        => 'nullable|in:Projeto,Obra,Convenio,Licitacao,Contrato',
    ]);

    foreach ($request->file('arquivos', []) as $file) {
        $path = $file->store('projetos/arquivos', 'public');

        ArquivoProjeto::create([
            'projeto_id' => $projeto->id,
            'nome'       => $file->getClientOriginalName(),
            'descricao'  => $data['descricao'] ?? null,
            'tag'        => $data['tag'] ?? null,
            'mime'       => $file->getClientMimeType(),
            'caminho'    => $path,
            'tamanho'    => $file->getSize(),
        ]);
    }

    return redirect()
        ->route('projetos.arquivos.index', $projeto->id)
        ->with('success', 'Arquivo(s) anexado(s) com sucesso!');
}

    public function edit(Projeto $projeto, ArquivoProjeto $arquivo)
    {
        // Reaproveita a mesma view
        return view('projetos.arquivos.create', compact('projeto', 'arquivo'));
    }
public function update(Request $request, Projeto $projeto, ArquivoProjeto $arquivo)
{
    $data = $request->validate([
        'nome'      => 'nullable|string|max:255',
        'arquivo'   => 'nullable|file|max:5120',
        'descricao' => 'nullable|string|max:255',
        'tag'       => 'nullable|in:Projeto,Obra,Convenio,Licitacao,Contrato',
    ]);

    if ($request->hasFile('arquivo')) {
        if ($arquivo->caminho && Storage::disk('public')->exists($arquivo->caminho)) {
            Storage::disk('public')->delete($arquivo->caminho);
        }
        $newPath = $request->file('arquivo')->store('projetos/arquivos', 'public');
        $arquivo->caminho = $newPath;
        $arquivo->mime    = $request->file('arquivo')->getClientMimeType();
        $arquivo->tamanho = $request->file('arquivo')->getSize();
    }

    $arquivo->nome      = $data['nome']      ?? $arquivo->nome;
    $arquivo->descricao = $data['descricao'] ?? $arquivo->descricao;
    $arquivo->tag       = $data['tag']       ?? $arquivo->tag;

    $arquivo->save();

    return redirect()
        ->route('projetos.arquivos.index', $projeto->id)
        ->with('success', 'Arquivo atualizado com sucesso!');
}

    public function destroy(Projeto $projeto, ArquivoProjeto $arquivo)
    {
        if ($arquivo->caminho && Storage::disk('public')->exists($arquivo->caminho)) {
            Storage::disk('public')->delete($arquivo->caminho);
        }
        $arquivo->delete();

        return back()->with('success', 'Arquivo excluído com sucesso.');
    }

    public function relatorioArquivosPdf(\App\Models\Projeto $projeto)
{
    $arquivos = $projeto->arquivos()->latest()->get()->map(function($a){
        $path   = $a->caminho;
        $nome   = $a->nome ?: basename($path ?? 'arquivo');
        $ext    = strtolower(pathinfo($nome, PATHINFO_EXTENSION));
        $mime   = strtolower($a->mime ?? '');
        $isImg  = Str::contains($mime, 'image') || in_array($ext, ['jpg','jpeg','png','webp','gif']);
        $isPdf  = $ext === 'pdf' || Str::contains($mime, 'pdf');
        $isDoc  = in_array($ext, ['doc','docx']);
        $isXls  = in_array($ext, ['xls','xlsx','csv']);

        $tipo = $isImg ? 'Imagem' : ($isPdf ? 'PDF' : ($isDoc ? 'Documento' : ($isXls ? 'Planilha' : 'Arquivo')));
        $url  = $path ? asset('storage/'.$path) : '';

        $size = '';
        try {
            if ($path && Storage::disk('public')->exists($path)) {
                $bytes = Storage::disk('public')->size($path);
                $size  = $this->humanBytes($bytes);
            }
        } catch (\Throwable $e) {}

        return (object)[
            'id'     => $a->id,
            'nome'   => $nome,
            'ext'    => strtoupper($ext ?: '-'),
            'tipo'   => $tipo,
            'tamanho'=> $size,
            'data'   => optional($a->created_at)->format('d/m/Y H:i'),
            'url'    => $url,
            'isImg'  => $isImg,
        ];
    });

    // Dompdf: habilite imagens remotas se ainda não estiver habilitado
    // config/dompdf.php => 'isRemoteEnabled' => true
    $pdf = \PDF::loadView('projetos.arquivos.relatorio-arquivos', [
        'projeto'  => $projeto,
        'arquivos' => $arquivos,
        'geradoEm' => now()->format('d/m/Y H:i'),
    ])->setPaper('a4', 'portrait');

    return $pdf->download('relatorio-arquivos-projeto-'.$projeto->id.'.pdf');
}

private function humanBytes($bytes): string
{
    if (!is_numeric($bytes)) return '';
    $u=['B','KB','MB','GB','TB']; $i=0;
    while ($bytes>=1024 && $i<count($u)-1){ $bytes/=1024; $i++; }
    return number_format($bytes, $i?1:0, ',', '.') . ' ' . $u[$i];
}


public function relatorio(\App\Models\Projeto $projeto)
{
    // ajuste o relacionamento conforme seu modelo (ex.: $projeto->arquivos)
    $arquivos = $projeto->arquivos()
        ->orderBy('created_at', 'asc')
        ->get();

    return view('projetos.arquivos.relatorio', compact('projeto', 'arquivos'));
}
}
