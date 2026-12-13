@extends('layouts.app')
@php $template = $template ?? null; @endphp

@section('title', $template ? 'Editar modelo' : 'Novo modelo')
@section('subtitle', $template ? 'Atualize o conteúdo padrão do modelo' : 'Cadastre um conteúdo padrão para gerar proposições')

@section('content')
    <div class="max-w-3xl space-y-4">
        <div class="rounded-2xl border border-indigo-200 bg-indigo-50/60 p-4 text-sm text-indigo-900">
            <p class="font-medium">Variáveis automáticas</p>
            <p class="mt-1 text-indigo-800">
                Use estas variáveis no ementa, texto ou justificativa e elas serão substituídas ao gerar a proposição:
                <code class="rounded bg-white px-1">@{{autor}}</code>,
                <code class="rounded bg-white px-1">@{{ano}}</code>,
                <code class="rounded bg-white px-1">@{{data}}</code>,
                <code class="rounded bg-white px-1">@{{municipio}}</code>.
            </p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <form method="POST"
                  action="{{ $template ? route('proposition-templates.update', $template) : route('proposition-templates.store') }}"
                  class="space-y-4">
                @csrf
                @if ($template)
                    @method('PUT')
                @endif

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Nome do modelo *</label>
                        <input name="name" value="{{ old('name', $template->name ?? '') }}" required
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Modalidade</label>
                        <select name="modality" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="">Qualquer tipo</option>
                            @foreach ($modalities as $value => $label)
                                <option value="{{ $value }}"
                                    @selected(old('modality', $template->modality?->value ?? '') === $value)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-slate-400">Opcional: sugere a modalidade ao usar o modelo.</p>
                        @error('modality') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Título padrão</label>
                    <input name="title" value="{{ old('title', $template->title ?? '') }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @error('title') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Destinatário</label>
                    <textarea name="addressee" rows="3" placeholder="Ao Excelentíssimo Senhor&#10;NOME DO DESTINATÁRIO&#10;Cargo"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('addressee', $template->addressee ?? '') }}</textarea>
                    <p class="mt-1 text-xs text-slate-400">Bloco de destinatário exibido no PDF. Aceita as variáveis automáticas.</p>
                    @error('addressee') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Ementa</label>
                    <textarea name="ementa" rows="3"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('ementa', $template->ementa ?? '') }}</textarea>
                    @error('ementa') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Texto</label>
                    <textarea name="text" rows="8"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('text', $template->text ?? '') }}</textarea>
                    @error('text') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Justificativa</label>
                    <textarea name="justification" rows="5"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('justification', $template->justification ?? '') }}</textarea>
                    @error('justification') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                @if (auth()->user()->isSuperAdmin())
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Câmara</label>
                        <select name="institution_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="">— Selecione —</option>
                            @foreach ($institutions as $institution)
                                <option value="{{ $institution->id }}"
                                    @selected((int) old('institution_id', $template->institution_id ?? 0) === $institution->id)>
                                    {{ $institution->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('institution_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                @endif

                <div class="flex items-center gap-2">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" id="is_active"
                           @checked((bool) old('is_active', $template->is_active ?? true))
                           class="h-4 w-4 rounded border-slate-300">
                    <label for="is_active" class="text-sm text-slate-700">Modelo ativo</label>
                </div>

                <div class="flex items-center gap-2 pt-2">
                    <button type="submit"
                            class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                        Salvar
                    </button>
                    <a href="{{ route('proposition-templates.index') }}"
                       class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Voltar
                    </a>
                </div>
            </form>
        </div>
    </div>
@endsection
