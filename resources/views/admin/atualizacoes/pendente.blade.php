@extends('layouts.administrativo')
@section('title', 'Controle de Atualizações')
@section('content')
<div class="main-content-container overflow-hidden pb-4">
    <x-sgf.cabecalho titulo="Controle de Atualizações" icone="ri-git-commit-line" :inicio="false" :caminho="['Administrativo' => route('administrativo.index'), 'Controle de Atualizações' => null]" />
    <x-sgf.card>
        <x-sgf.vazio titulo="O Controle de Atualizações ainda não está instalado neste banco" icone="ri-database-2-line">
            <p class="mt-2 mb-0">Rode no banco do SGD o arquivo <code>database/sql/2026-11-23-controle-atualizacoes.sql</code>.
                Ele só mexe nas tabelas do próprio controle (cria as que faltam e as colunas novas), já traz os registros de outubro e novembro de 2026 e a tabela de preços da cobrança.</p>
        </x-sgf.vazio>
    </x-sgf.card>
</div>
@endsection
