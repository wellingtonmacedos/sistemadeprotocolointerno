<?php

namespace App\Http\Controllers;

use App\Enums\PropositionModality;
use App\Models\Institution;
use App\Models\PropositionTemplate;
use App\Services\AuditLogger;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * CRUD dos modelos de proposição (conteúdo padrão por tipo de proposição).
 */
class PropositionTemplateController extends Controller
{
    public function index(Request $request)
    {
        $q = $request->string('q')->toString();

        $templates = PropositionTemplate::query()
            ->when($q !== '', fn ($query) => $query->where('name', 'like', "%{$q}%"))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('proposition-templates.index', [
            'templates' => $templates,
            'q' => $q,
        ]);
    }

    public function create()
    {
        return view('proposition-templates.form', [
            'template' => null,
            'modalities' => PropositionModality::options(),
            'institutions' => auth()->user()->isSuperAdmin() ? Institution::orderBy('name')->get() : collect(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['institution_id'] = auth()->user()->isSuperAdmin()
            ? ($request->input('institution_id') ?: null)
            : Tenant::id();

        $template = PropositionTemplate::create($data);

        AuditLogger::log('proposition_template.created', $template, [], $data, 'Modelo de proposição criado: '.$template->name);

        return redirect()->route('proposition-templates.index')
            ->with('success', 'Modelo de proposição cadastrado com sucesso.');
    }

    public function edit(PropositionTemplate $template)
    {
        return view('proposition-templates.form', [
            'template' => $template,
            'modalities' => PropositionModality::options(),
            'institutions' => auth()->user()->isSuperAdmin() ? Institution::orderBy('name')->get() : collect(),
        ]);
    }

    public function update(Request $request, PropositionTemplate $template)
    {
        $data = $this->validated($request);

        if (auth()->user()->isSuperAdmin()) {
            $data['institution_id'] = $request->input('institution_id') ?: $template->institution_id;
        } else {
            $data['institution_id'] = Tenant::id();
        }

        $before = $template->only(array_keys($data));
        $template->update($data);

        AuditLogger::log('proposition_template.updated', $template, $before, $data, 'Modelo de proposição atualizado: '.$template->name);

        return redirect()->route('proposition-templates.index')
            ->with('success', 'Modelo de proposição atualizado com sucesso.');
    }

    public function destroy(PropositionTemplate $template)
    {
        $old = $template->getAttributes();
        $template->delete();

        AuditLogger::log('proposition_template.deleted', $template, $old, [], 'Modelo de proposição excluído: '.$template->name);

        return back()->with('success', 'Modelo de proposição excluído com sucesso.');
    }

    /**
     * @return array<string,mixed>
     */
    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'modality' => ['nullable', Rule::in(array_keys(PropositionModality::options()))],
            'title' => ['nullable', 'string', 'max:255'],
            'addressee' => ['nullable', 'string'],
            'ementa' => ['nullable', 'string'],
            'text' => ['nullable', 'string'],
            'justification' => ['nullable', 'string'],
            'is_active' => ['boolean'],
            'institution_id' => ['nullable', 'exists:institutions,id'],
        ]);

        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
