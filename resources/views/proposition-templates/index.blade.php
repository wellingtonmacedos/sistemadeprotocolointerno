@extends('layouts.app')

@section('title', 'Modelos de proposição')
@section('subtitle', 'Conteúdo padrão por tipo de proposição')

@section('actions')
    @if (auth()->user()->hasPermission('proposition_templates.manage'))
        <a href="{{ route('proposition-templates.create') }}"
           class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
            Novo modelo
        </a>
    @endif
@endsection

@section('content')
    <form method="GET" action="{{ route('proposition-templates.index') }}" class="mb-4 flex flex-wrap items-end gap-3">
        <div class="min-w-[240px] flex-1">
            <label class="mb-1 block text-sm font-medium text-slate-700">Buscar</label>
            <input name="q" value="{{ $q }}" placeholder="Nome do modelo"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <button type="submit"
                class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-900">
            Buscar
        </button>
        @if ($q !== '')
            <a href="{{ route('proposition-templates.index') }}"
               class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                Limpar
            </a>
        @endif
    </form>

    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <table class="w-full text-sm">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Nome</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Modalidade</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Situação</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Ações</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($templates as $template)
                <tr class="border-b border-slate-50 last:border-0">
                    <td class="px-4 py-3 font-medium text-slate-800">{{ $template->name }}</td>
                    <td class="px-4 py-3 text-slate-700">{{ $template->modality?->label() ?? 'Qualquer tipo' }}</td>
                    <td class="px-4 py-3">
                        <x-badge :color="$template->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600'">
                            {{ $template->is_active ? 'Ativo' : 'Inativo' }}
                        </x-badge>
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex justify-end gap-2">
                            @if (auth()->user()->hasPermission('proposition_templates.manage'))
                                <a href="{{ route('proposition-templates.edit', $template) }}"
                                   class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">
                                    Editar
                                </a>
                                <form method="POST" action="{{ route('proposition-templates.destroy', $template) }}"
                                      onsubmit="return confirm('Deseja realmente excluir este modelo?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="rounded-lg bg-red-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-red-700">
                                        Excluir
                                    </button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="px-4 py-6 text-center text-sm text-slate-400">Nenhum modelo cadastrado.</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $templates->links() }}</div>
@endsection
