<?php

namespace Tests\Feature;

use App\Enums\PropositionModality;
use App\Models\PropositionTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Modelos de proposição: CRUD e uso na tela de nova proposição.
 */
class PropositionTemplateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    public function test_admin_can_create_template(): void
    {
        $institution = $this->makeInstitution();
        $admin = $this->makeUser($institution);

        $this->actingAs($admin);

        $this->post(route('proposition-templates.store'), [
            'name' => 'Projeto de Lei padrão',
            'modality' => PropositionModality::PROJETO_LEI->value,
            'title' => 'Institui {{autor}}',
            'addressee' => "Ao Excelentíssimo Senhor\nPrefeito Municipal",
            'ementa' => 'Dispõe sobre matéria em {{municipio}}.',
            'text' => 'Art. 1º ...',
            'justification' => 'Justifica-se pelo ano {{ano}}.',
            'is_active' => '1',
        ])->assertRedirect(route('proposition-templates.index'));

        $template = PropositionTemplate::withoutGlobalScopes()->latest('id')->firstOrFail();

        $this->assertSame('Projeto de Lei padrão', $template->name);
        $this->assertSame(PropositionModality::PROJETO_LEI, $template->modality);
        $this->assertSame($institution->id, $template->institution_id);
        $this->assertStringContainsString('Prefeito Municipal', (string) $template->addressee);
        $this->assertTrue($template->is_active);
    }

    public function test_admin_can_update_and_delete_template(): void
    {
        $institution = $this->makeInstitution();
        $admin = $this->makeUser($institution);

        $this->actingAs($admin);

        $template = PropositionTemplate::withoutGlobalScopes()->create([
            'institution_id' => $institution->id,
            'name' => 'Modelo antigo',
            'is_active' => true,
        ]);

        $this->put(route('proposition-templates.update', $template), [
            'name' => 'Modelo atualizado',
            'is_active' => '0',
        ])->assertRedirect(route('proposition-templates.index'));

        $template->refresh();
        $this->assertSame('Modelo atualizado', $template->name);
        $this->assertFalse($template->is_active);

        $this->delete(route('proposition-templates.destroy', $template))->assertRedirect();
        $this->assertSoftDeleted('proposition_templates', ['id' => $template->id]);
    }

    public function test_user_without_permission_cannot_manage_templates(): void
    {
        $institution = $this->makeInstitution();
        $user = $this->makeUser($institution, 'recepcao_protocolo');

        $this->actingAs($user);

        $this->get(route('proposition-templates.index'))->assertForbidden();
        $this->get(route('proposition-templates.create'))->assertForbidden();
    }

    public function test_template_screens_render(): void
    {
        $institution = $this->makeInstitution();
        $admin = $this->makeUser($institution);

        $template = PropositionTemplate::withoutGlobalScopes()->create([
            'institution_id' => $institution->id,
            'name' => 'Modelo renderizável',
            'modality' => PropositionModality::PROJETO_LEI,
            'is_active' => true,
        ]);

        $this->actingAs($admin);

        $this->get(route('proposition-templates.index'))->assertOk();
        $this->get(route('proposition-templates.create'))->assertOk();
        $this->get(route('proposition-templates.edit', $template))->assertOk();
    }

    public function test_create_proposition_view_lists_active_templates(): void
    {
        $institution = $this->makeInstitution();
        $admin = $this->makeUser($institution);

        PropositionTemplate::withoutGlobalScopes()->create([
            'institution_id' => $institution->id,
            'name' => 'Modelo visível',
            'is_active' => true,
        ]);
        PropositionTemplate::withoutGlobalScopes()->create([
            'institution_id' => $institution->id,
            'name' => 'Modelo oculto',
            'is_active' => false,
        ]);

        $this->actingAs($admin);

        $response = $this->get(route('propositions.create'));

        $response->assertOk();
        $response->assertSee('Novo a partir de um modelo');
        $response->assertSee('Modelo visível');
        $response->assertDontSee('Modelo oculto');
    }
}
