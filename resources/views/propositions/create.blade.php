@extends('layouts.app')

@section('title', 'Nova proposição')
@section('subtitle', 'Cadastre um rascunho de proposição legislativa')

@section('content')
    <form method="POST" action="{{ route('propositions.store') }}" enctype="multipart/form-data"
          class="space-y-6">
        @csrf

        @if ($templates->isNotEmpty())
            <div class="rounded-2xl border border-indigo-200 bg-indigo-50/60 p-4">
                <label for="template-selector" class="mb-1 block text-sm font-medium text-indigo-900">Novo a partir de um modelo</label>
                <select id="template-selector"
                        class="w-full max-w-md rounded-lg border border-indigo-300 px-3 py-2 text-sm">
                    <option value="">— Selecione um modelo (opcional) —</option>
                    @foreach ($templates as $template)
                        <option value="{{ $template->id }}">
                            {{ $template->name }}{{ $template->modality ? ' · '.$template->modality->label() : '' }}
                        </option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-indigo-700">
                    Selecione o autor acima antes de escolher o modelo. Os campos de título, destinatário, ementa, texto e justificativa serão preenchidos e podem ser editados.
                </p>
            </div>
        @endif

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="mb-4 text-sm font-semibold uppercase tracking-wide text-slate-500">Dados da proposição</h2>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                @if ($institutions->isNotEmpty())
                    <div class="md:col-span-2">
                        <label class="mb-1 block text-sm font-medium text-slate-700">Câmara *</label>
                        <select name="institution_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="">Selecione a câmara...</option>
                            @foreach ($institutions as $institution)
                                <option value="{{ $institution->id }}" @selected((string) old('institution_id') === (string) $institution->id)>
                                    {{ $institution->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('institution_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                @endif

                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Modalidade *</label>
                    <select name="modality" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Selecione...</option>
                        @foreach ($modalities as $value => $label)
                            <option value="{{ $value }}" @selected(old('modality') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('modality') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Origem *</label>
                    <select name="origin" id="proposition-origin" required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($origins as $value => $label)
                            <option value="{{ $value }}" @selected(old('origin', 'legislativo') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-slate-400">Executivo: projetos de lei, vetos e mensagens enviados pelo Prefeito.</p>
                    @error('origin') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="md:col-span-2">
                    <label class="mb-1 block text-sm font-medium text-slate-700">Autor (vereador) *</label>
                    <select name="author_councilor_id" id="author-councilor"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Selecione...</option>
                        @foreach ($councilors as $councilor)
                            <option value="{{ $councilor->id }}" @selected((string) old('author_councilor_id') === (string) $councilor->id)>
                                {{ $councilor->name }}{{ $councilor->party ? ' · '.$councilor->party : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('author_councilor_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="md:col-span-2 hidden">
                    <label class="mb-1 block text-sm font-medium text-slate-700">Autor externo (nome ou cargo) *</label>
                    <input name="author_external_name" id="author-external" value="{{ old('author_external_name') }}"
                           placeholder="Ex.: Prefeito Municipal, Secretaria de Saúde"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @error('author_external_name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="md:col-span-2">
                    <label class="mb-1 block text-sm font-medium text-slate-700">Coautores</label>
                    <select name="coauthor_ids[]" multiple size="5"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($councilors as $councilor)
                            <option value="{{ $councilor->id }}"
                                    @selected(collect(old('coauthor_ids', []))->contains($councilor->id))>
                                {{ $councilor->name }}{{ $councilor->party ? ' · '.$councilor->party : '' }}
                            </option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-slate-400">Use Ctrl (ou Cmd) para selecionar mais de um vereador.</p>
                    @error('coauthor_ids') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    @error('coauthor_ids.*') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="md:col-span-2">
                    <label class="mb-1 block text-sm font-medium text-slate-700">Título *</label>
                    <input name="title" value="{{ old('title') }}" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @error('title') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="md:col-span-2">
                    <label class="mb-1 block text-sm font-medium text-slate-700">Destinatário</label>
                    <textarea name="addressee" rows="3"
                              placeholder="Ao Excelentíssimo Senhor&#10;NOME DO DESTINATÁRIO&#10;Cargo"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('addressee') }}</textarea>
                    <p class="mt-1 text-xs text-slate-400">Bloco de destinatário exibido no PDF. Ex.: "Ao Excelentíssimo Senhor / Nome / Cargo".</p>
                    @error('addressee') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="md:col-span-2">
                    <label class="mb-1 block text-sm font-medium text-slate-700">Ementa *</label>
                    <textarea name="ementa" rows="3" required
                              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('ementa') }}</textarea>
                    @error('ementa') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="md:col-span-2">
                    <label class="mb-1 block text-sm font-medium text-slate-700">Texto</label>
                    <textarea name="text" rows="8"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('text') }}</textarea>
                    @error('text') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="md:col-span-2">
                    <label class="mb-1 block text-sm font-medium text-slate-700">Justificativa</label>
                    <textarea name="justification" rows="5"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('justification') }}</textarea>
                    @error('justification') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="md:col-span-2">
                    <label class="mb-1 block text-sm font-medium text-slate-700">Observações</label>
                    <textarea name="observations" rows="3"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('observations') }}</textarea>
                    @error('observations') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="md:col-span-2">
                    <label class="mb-1 block text-sm font-medium text-slate-700">Anexos</label>
                    <input type="file" name="attachments[]" multiple accept=".pdf,.jpg,.jpeg,.png"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <p class="mt-1 text-xs text-slate-400">Formatos aceitos: PDF, JPG, JPEG e PNG.</p>
                    @error('attachments') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    @error('attachments.*') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-2">
            <a href="{{ route('propositions.index') }}"
               class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                Cancelar
            </a>
            <button type="submit"
                    class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                Salvar rascunho
            </button>
        </div>
    </form>

    @push('scripts')
        @include('propositions.partials.author-toggle')

        @php
            $tenant = \App\Support\Tenant::get();
            $templatesPayload = $templates->mapWithKeys(fn ($t) => [
                (string) $t->id => [
                    'modality' => $t->modality?->value,
                    'title' => $t->title,
                    'addressee' => $t->addressee,
                    'ementa' => $t->ementa,
                    'text' => $t->text,
                    'justification' => $t->justification,
                ],
            ])->all();
        @endphp
        <script type="application/json" id="proposition-templates-data">
            {!! json_encode([
                'templates' => $templatesPayload,
                'vars' => [
                    'ano' => now()->year,
                    'data' => now()->format('d/m/Y'),
                    'municipio' => $tenant?->name ?? '',
                ],
            ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
        </script>
        <script>
            (function () {
                const selector = document.getElementById('template-selector');
                const node = document.getElementById('proposition-templates-data');
                if (!selector || !node) return;

                let data;
                try { data = JSON.parse(node.textContent); } catch (e) { return; }

                const form = selector.closest('form');
                const field = (name) => form ? form.querySelector('[name="' + name + '"]') : null;

                const authorName = () => {
                    const councilor = document.getElementById('author-councilor');
                    if (councilor && councilor.value) {
                        return councilor.options[councilor.selectedIndex].text.trim().split(' · ')[0];
                    }
                    const external = document.getElementById('author-external');
                    return external && external.value ? external.value.trim() : '';
                };

                const apply = (value, vars) => {
                    if (!value) return value;
                    return value.replace(/\{\{\s*(\w+)\s*\}\}/g, (match, key) =>
                        Object.prototype.hasOwnProperty.call(vars, key) ? vars[key] : match);
                };

                selector.addEventListener('change', () => {
                    const tpl = data.templates[selector.value];
                    if (!tpl) return;

                    if (!window.confirm('Preencher os campos com o modelo selecionado? O conteúdo atual desses campos será substituído.')) {
                        selector.value = '';
                        return;
                    }

                    const vars = Object.assign({}, data.vars, { autor: authorName() });

                    const set = (name, value) => {
                        const el = field(name);
                        if (el && value) el.value = apply(value, vars);
                    };

                    set('title', tpl.title);
                    set('addressee', tpl.addressee);
                    set('ementa', tpl.ementa);
                    set('text', tpl.text);
                    set('justification', tpl.justification);

                    if (tpl.modality) {
                        const modality = field('modality');
                        if (modality) modality.value = tpl.modality;
                    }
                });
            })();
        </script>
    @endpush
@endsection
