<?php

namespace App\Http\Controllers\Api;

use App\Enums\PropositionOrigin;
use App\Enums\PropositionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StorePropositionRequest;
use App\Http\Resources\PropositionResource;
use App\Models\AuditLog;
use App\Models\Proposition;
use App\Models\User;
use App\Services\PropositionService;
use Illuminate\Http\Request;

/**
 * API REST para o sistema de gabinete.
 *
 * Autenticação por Bearer token (Laravel Sanctum). O token fica preso a um
 * usuário — logo, à sua Câmara e ao seu vereador. O gabinete cria a proposição
 * (rascunho) e a envia; a análise e o registro oficial seguem no painel web.
 */
class PropositionApiController extends Controller
{
    public function __construct(private readonly PropositionService $service) {}

    /** Identidade do token: usuário, Câmara e vereador vinculados. */
    public function me(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
            'institution' => $user->institution ? [
                'id' => $user->institution->id,
                'name' => $user->institution->name,
            ] : null,
            'councilor' => $user->councilor ? [
                'id' => $user->councilor->id,
                'name' => $user->councilor->name,
            ] : null,
        ]);
    }

    /** Lista as proposições visíveis ao vereador do token (autoria, coautoria ou Plenário). */
    public function index(Request $request)
    {
        $query = Proposition::query()->with(['author', 'reviewer']);

        if ($request->filled('q')) {
            $term = $request->string('q');
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', "%{$term}%")
                    ->orWhere('ementa', 'like', "%{$term}%")
                    ->orWhere('official_number', 'like', "%{$term}%");
            });
        }

        if ($request->filled('modality')) {
            $query->where('modality', $request->input('modality'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $user = $request->user();

        if ($user->actsAsCouncilor() && $user->councilor_id) {
            $query->visibleToCouncilor($user->councilor_id);
        }

        $perPage = min(max((int) $request->input('per_page', 20), 1), 100);

        return PropositionResource::collection(
            $query->latest()->paginate($perPage)->withQueryString()
        );
    }

    public function show(Proposition $proposition)
    {
        $proposition->load([
            'author', 'authors', 'attachments',
            'forwardings.commission', 'forwardings.sector',
            'reviewer', 'registrar',
        ]);

        return new PropositionResource($proposition);
    }

    /** Cria a proposição como rascunho, com a autoria derivada do token. */
    public function store(StorePropositionRequest $request)
    {
        $user = $request->user();

        $data = $request->validated();
        $data['institution_id'] = $user->institution_id;
        $data['origin'] = PropositionOrigin::LEGISLATIVO->value;
        $data['author_councilor_id'] = $this->councilorId($user);

        $proposition = $this->service->create($data, $user);

        return (new PropositionResource($proposition->load('author')))
            ->response()
            ->setStatusCode(201);
    }

    /** Atualiza a proposição (somente rascunho ou devolvida, do próprio autor). */
    public function update(StorePropositionRequest $request, Proposition $proposition)
    {
        $this->authorizeDraft($request->user(), $proposition);

        $data = $request->validated();
        $data['author_councilor_id'] = $proposition->author_councilor_id;

        $this->service->update($proposition, $data);

        return new PropositionResource($proposition->refresh()->load('author'));
    }

    /** Envia a proposição para a análise da Secretaria Legislativa. */
    public function submit(Request $request, Proposition $proposition)
    {
        $this->authorizeDraft($request->user(), $proposition);

        $this->service->submit($proposition, $request->user());

        return new PropositionResource($proposition->refresh()->load('author'));
    }

    /** Histórico/andamento da proposição (auditoria). */
    public function timeline(Proposition $proposition)
    {
        $logs = AuditLog::query()
            ->where('auditable_type', Proposition::class)
            ->where('auditable_id', $proposition->id)
            ->latest()
            ->get();

        return response()->json([
            'data' => $logs->map(fn (AuditLog $log) => [
                'action' => $log->action,
                'description' => $log->description,
                'status' => $log->new_values['status'] ?? null,
                'created_at' => $log->created_at?->toIso8601String(),
            ]),
        ]);
    }

    /** O token precisa estar vinculado a um vereador para criar proposições. */
    private function councilorId(User $user): int
    {
        if ($user->councilor_id === null) {
            abort(422, 'O token desta integração não está vinculado a um vereador. '
                .'Vincule o usuário a um vereador e reemita o token.');
        }

        return (int) $user->councilor_id;
    }

    /** Edição/envio restritos ao autor e a proposições em rascunho ou devolvidas. */
    private function authorizeDraft(User $user, Proposition $proposition): void
    {
        if ($user->councilor_id === null || (int) $proposition->author_councilor_id !== (int) $user->councilor_id) {
            abort(403, 'Esta proposição pertence a outro vereador.');
        }

        if (! in_array($proposition->status, [PropositionStatus::RASCUNHO, PropositionStatus::DEVOLVIDA], true)) {
            abort(422, 'Somente proposições em rascunho ou devolvidas podem ser editadas ou enviadas.');
        }
    }
}
