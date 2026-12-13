<?php

namespace App\Http\Controllers;

use App\Enums\ForwardingStatus;
use App\Models\Proposition;
use App\Models\PropositionForwarding;
use App\Services\AuditLogger;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * FASE 2 — Encaminhamento de proposições para comissões ou setores e
 * acompanhamento da situação.
 */
class PropositionForwardingController extends Controller
{
    public function store(Request $request, Proposition $proposition)
    {
        $data = $request->validate([
            'destination_type' => ['nullable', Rule::in(['commission', 'sector'])],
            'commission_id' => ['nullable', Tenant::scopedExists('commissions')],
            'sector_id' => ['nullable', Tenant::scopedExists('sectors')],
            'deadline' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [], ['commission_id' => 'comissão', 'sector_id' => 'setor', 'destination_type' => 'destino']);

        $destinationType = $data['destination_type'] ?? null;
        $commissionId = $data['commission_id'] ?? null;
        $sectorId = $data['sector_id'] ?? null;

        // Exatamente um destino: comissão OU setor.
        if ($destinationType === 'commission') {
            $sectorId = null;
        } elseif ($destinationType === 'sector') {
            $commissionId = null;
        } elseif ($commissionId !== null && $sectorId !== null) {
            throw ValidationException::withMessages(['destination_type' => 'Selecione apenas um destino: comissão ou setor.']);
        }

        if ($commissionId === null && $sectorId === null) {
            $field = $destinationType === 'sector' ? 'sector_id' : 'commission_id';

            throw ValidationException::withMessages([
                $field => $field === 'sector_id' ? 'Selecione o setor de destino.' : 'Selecione a comissão de destino.',
            ]);
        }

        $forwarding = $proposition->forwardings()->create([
            'institution_id' => $proposition->institution_id,
            'commission_id' => $commissionId,
            'sector_id' => $sectorId,
            'status' => ForwardingStatus::AGUARDANDO_RECEBIMENTO,
            'deadline' => $data['deadline'] ?? null,
            'notes' => $data['notes'] ?? null,
            'forwarded_by' => $request->user()->id,
            'forwarded_at' => now(),
        ]);

        $forwarding->load(['commission', 'sector']);

        AuditLogger::log('proposition.forwarded', $proposition, [], [
            'commission_id' => $forwarding->commission_id,
            'sector_id' => $forwarding->sector_id,
            'destination' => $forwarding->destinationName(),
        ], 'Encaminhada para '.$forwarding->destinationName().'.');

        return back()->with('success', 'Proposição encaminhada para '.$forwarding->destinationName().'.');
    }

    public function receive(Request $request, PropositionForwarding $forwarding)
    {
        $this->authorizeDestinationAction($request, $forwarding);

        if ($forwarding->received_at === null) {
            $forwarding->update([
                'status' => ForwardingStatus::EM_ANALISE,
                'received_by' => $request->user()->id,
                'received_at' => now(),
            ]);

            AuditLogger::log('proposition.forwarding_received', $forwarding->proposition, [], [
                'destination' => $forwarding->destinationName(),
            ], 'Recebimento confirmado por '.$forwarding->destinationName().'.');
        }

        return back()->with('success', 'Recebimento registrado.');
    }

    public function updateStatus(Request $request, PropositionForwarding $forwarding)
    {
        $this->authorizeDestinationAction($request, $forwarding);

        $data = $request->validate([
            'status' => ['required', 'in:'.implode(',', array_keys(ForwardingStatus::manualOptions()))],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $status = ForwardingStatus::from($data['status']);

        $forwarding->update([
            'status' => $status,
            'notes' => $data['notes'] ?? $forwarding->notes,
            'completed_by' => $status === ForwardingStatus::CONCLUIDA ? $request->user()->id : $forwarding->completed_by,
            'completed_at' => $status === ForwardingStatus::CONCLUIDA ? now() : null,
        ]);

        AuditLogger::log('proposition.forwarding_updated', $forwarding->proposition, [], [
            'status' => $status->value,
        ], 'Situação do encaminhamento alterada para '.$status->label().'.');

        return back()->with('success', 'Situação do encaminhamento atualizada.');
    }

    public function destroy(Request $request, PropositionForwarding $forwarding)
    {
        $data = $request->validate([
            'justification' => ['required', 'string', 'min:5', 'max:2000'],
        ], [], ['justification' => 'justificativa']);

        AuditLogger::log('proposition.forwarding_cancelled', $forwarding->proposition, [
            'destination' => $forwarding->destinationName(),
            'status' => $forwarding->status->value,
        ], [], 'Encaminhamento cancelado. Justificativa: '.$data['justification']);

        $forwarding->delete();

        return back()->with('success', 'Encaminhamento cancelado.');
    }

    /**
     * Recebimento e movimentação da situação: permitido a quem possui a
     * permissão global de encaminhar OU a qualquer membro ativo da comissão de
     * destino OU a um usuário pertencente ao setor de destino.
     * Criar/cancelar encaminhamento continua restrito à permissão.
     */
    private function authorizeDestinationAction(Request $request, PropositionForwarding $forwarding): void
    {
        $user = $request->user();

        if ($user === null) {
            abort(403);
        }

        if ($user->hasPermission('propositions.forward')) {
            return;
        }

        if ($forwarding->commission_id !== null) {
            abort_unless(
                $user->isActiveCommissionMember((int) $forwarding->commission_id),
                403,
                'Apenas membros da comissão ou perfis autorizados podem movimentar este encaminhamento.'
            );

            return;
        }

        // Destino é um setor: somente quem pertence ao setor pode movimentar.
        abort_unless(
            $forwarding->sector_id !== null && (int) $user->sector_id === (int) $forwarding->sector_id,
            403,
            'Apenas usuários do setor de destino ou perfis autorizados podem movimentar este encaminhamento.'
        );
    }
}
