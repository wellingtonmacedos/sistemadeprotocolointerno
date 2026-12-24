<?php

namespace Tests\Feature;

use App\Enums\PropositionStatus;
use App\Models\Institution;
use App\Models\Proposition;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * API REST de proposições para integração com o sistema de gabinete.
 */
class PropositionApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    private function makeProposition(Institution $institution, array $attributes = []): Proposition
    {
        return Proposition::withoutGlobalScopes()->create(array_merge([
            'institution_id' => $institution->id,
            'modality' => 'projeto_lei',
            'year' => (int) now()->year,
            'title' => 'Proposição de teste',
            'ementa' => 'Ementa de teste',
            'status' => PropositionStatus::RASCUNHO->value,
        ], $attributes));
    }

    public function test_requires_authentication(): void
    {
        $this->getJson('/api/propositions')->assertUnauthorized();
    }

    public function test_token_creates_proposition_as_draft_with_own_authorship(): void
    {
        $institution = $this->makeInstitution();
        $councilor = $this->makeCouncilor($institution);
        $user = $this->makeUser($institution, 'vereador', ['councilor_id' => $councilor->id]);

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/propositions', [
            'modality' => 'indicacao',
            'title' => 'Indicação do gabinete',
            'ementa' => 'Ementa de teste',
            'text' => 'Texto da proposição',
        ]);

        $response->assertCreated();
        $response->assertJsonPath('data.status', PropositionStatus::RASCUNHO->value);
        $response->assertJsonPath('data.author.id', $councilor->id);

        $this->assertDatabaseHas('propositions', [
            'id' => $response->json('data.id'),
            'institution_id' => $institution->id,
            'author_councilor_id' => $councilor->id,
            'modality' => 'indicacao',
        ]);
    }

    public function test_token_can_submit_its_own_draft(): void
    {
        $institution = $this->makeInstitution();
        $councilor = $this->makeCouncilor($institution);
        $user = $this->makeUser($institution, 'vereador', ['councilor_id' => $councilor->id]);

        $proposition = $this->makeProposition($institution, ['author_councilor_id' => $councilor->id]);

        Sanctum::actingAs($user);

        $response = $this->postJson("/api/propositions/{$proposition->id}/submit");

        $response->assertOk();
        $response->assertJsonPath('data.status', PropositionStatus::ENVIADA->value);
    }

    public function test_listing_hides_other_councilors_and_other_institutions(): void
    {
        $institution = $this->makeInstitution();
        $mine = $this->makeCouncilor($institution);
        $other = $this->makeCouncilor($institution);
        $user = $this->makeUser($institution, 'vereador', ['councilor_id' => $mine->id]);

        $otherProposition = $this->makeProposition($institution, ['author_councilor_id' => $other->id]);

        $strangerInstitution = $this->makeInstitution();
        $stranger = $this->makeCouncilor($strangerInstitution);
        $strangerProposition = $this->makeProposition($strangerInstitution, ['author_councilor_id' => $stranger->id]);

        Sanctum::actingAs($user);

        $list = $this->getJson('/api/propositions');
        $list->assertOk();

        $ids = collect($list->json('data'))->pluck('id');
        $this->assertFalse($ids->contains($otherProposition->id));
        $this->assertFalse($ids->contains($strangerProposition->id));

        // Isolamento entre Câmaras no acesso direto.
        $this->getJson("/api/propositions/{$strangerProposition->id}")->assertNotFound();
    }

    public function test_cannot_edit_or_submit_another_councilors_proposition(): void
    {
        $institution = $this->makeInstitution();
        $mine = $this->makeCouncilor($institution);
        $other = $this->makeCouncilor($institution);
        $user = $this->makeUser($institution, 'vereador', ['councilor_id' => $mine->id]);

        $proposition = $this->makeProposition($institution, ['author_councilor_id' => $other->id]);

        Sanctum::actingAs($user);

        $this->putJson("/api/propositions/{$proposition->id}", [
            'modality' => 'indicacao',
            'title' => 'Tentativa indevida',
            'ementa' => 'Ementa',
        ])->assertForbidden();

        $this->postJson("/api/propositions/{$proposition->id}/submit")->assertForbidden();
    }

    public function test_cannot_edit_proposition_already_submitted(): void
    {
        $institution = $this->makeInstitution();
        $councilor = $this->makeCouncilor($institution);
        $user = $this->makeUser($institution, 'vereador', ['councilor_id' => $councilor->id]);

        $proposition = $this->makeProposition($institution, [
            'author_councilor_id' => $councilor->id,
            'status' => PropositionStatus::ENVIADA->value,
        ]);

        Sanctum::actingAs($user);

        $this->putJson("/api/propositions/{$proposition->id}", [
            'modality' => 'indicacao',
            'title' => 'Alteração indevida',
            'ementa' => 'Ementa',
        ])->assertStatus(422);
    }

    public function test_me_returns_institution_and_councilor_binding(): void
    {
        $institution = $this->makeInstitution();
        $councilor = $this->makeCouncilor($institution);
        $user = $this->makeUser($institution, 'vereador', ['councilor_id' => $councilor->id]);

        Sanctum::actingAs($user);

        $this->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('institution.id', $institution->id)
            ->assertJsonPath('councilor.id', $councilor->id);
    }

    public function test_user_without_councilor_link_cannot_create(): void
    {
        $institution = $this->makeInstitution();
        $user = $this->makeUser($institution, 'vereador');

        Sanctum::actingAs($user);

        $this->postJson('/api/propositions', [
            'modality' => 'indicacao',
            'title' => 'Indicação',
            'ementa' => 'Ementa',
        ])->assertStatus(422);
    }
}
