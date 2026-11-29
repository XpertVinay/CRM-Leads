<?php

namespace Tests\Feature\Leads;

use App\Modules\Compliance\Services\GdprComplianceService;
use App\Modules\Leads\Livewire\LeadDetailModal;
use App\Modules\Leads\Models\Lead;
use App\Modules\Pipeline\Models\Activity;
use App\Modules\Tenancy\Enums\TenantRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\WithTenancyHelpers;
use Tests\TestCase;

class LeadMessagesTest extends TestCase
{
    use RefreshDatabase, WithTenancyHelpers;

    public function test_lead_detail_message_section_crud_timeline_and_gdpr_export(): void
    {
        ['organization' => $org, 'user' => $admin] = $this->createOrgWithUser(TenantRole::OrgAdmin->value);
        $this->actingAsOrgMember($admin, $org);

        $lead = Lead::create([
            'organization_id' => $org->id,
            'type' => 'B2B',
            'status' => 'qualified',
            'first_name' => 'Aarav',
            'last_name' => 'Sharma',
            'company_name' => 'Sharma Logistics',
            'phone' => '+919876543210',
        ]);

        $otherLead = Lead::create([
            'organization_id' => $org->id,
            'type' => 'B2C',
            'status' => 'new',
            'first_name' => 'Neha',
        ]);

        // Validation checks
        $this->postJson(route('ajax.leads.messages.store', $lead), [
            'message' => '',
            'channel' => 'invalid_channel',
            'brief_type' => 'invalid_type',
        ])->assertStatus(422)->assertJsonValidationErrors(['message', 'channel', 'brief_type']);

        // Save a WhatsApp Lead Progress brief
        $res1 = $this->postJson(route('ajax.leads.messages.store', $lead), [
            'message' => 'Client confirmed 50 seats requirement over WhatsApp.',
            'channel' => 'whatsapp',
            'brief_type' => 'lead_progress',
        ])->assertCreated();

        $msg1Id = $res1->json('data.id');
        $this->assertSame('whatsapp', $res1->json('data.action'));
        $this->assertSame('whatsapp', $res1->json('data.metadata.channel'));
        $this->assertSame('lead_progress', $res1->json('data.metadata.brief_type'));

        // Save a Deal Closure brief
        $res2 = $this->postJson(route('ajax.leads.messages.store', $lead), [
            'message' => 'Final pricing approved on WhatsApp; ready for deal closure.',
            'channel' => 'whatsapp',
            'brief_type' => 'deal_closure',
        ])->assertCreated();

        $msg2Id = $res2->json('data.id');

        // List endpoint returns both in reverse chronological order
        $this->getJson(route('ajax.leads.messages.index', $lead))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $msg2Id)
            ->assertJsonPath('data.1.id', $msg1Id);

        // Lead Detail Blade page renders the Message section & both briefs
        $this->get(route('leads.show', $lead))
            ->assertOk()
            ->assertSee('Messages — WhatsApp Discussion &amp; Deal Brief', false)
            ->assertSee('Client confirmed 50 seats requirement over WhatsApp.')
            ->assertSee('Final pricing approved on WhatsApp; ready for deal closure.')
            ->assertSee('Lead Progress')
            ->assertSee('Deal Closure');

        // Activity timeline includes both messages
        $this->getJson(route('ajax.activities.index', [
            'activitable_type' => 'lead',
            'activitable_id' => $lead->id,
        ]))
            ->assertOk()
            ->assertJsonCount(2, 'data');

        // GDPR export includes the message activities
        $export = app(GdprComplianceService::class)->exportLead($lead);
        $this->assertCount(2, $export['activities']);

        // Cannot delete a message through a different lead's endpoint
        $this->deleteJson(route('ajax.leads.messages.destroy', [$otherLead, $msg1Id]))
            ->assertNotFound();

        // Can delete from owning lead
        $this->deleteJson(route('ajax.leads.messages.destroy', [$lead, $msg1Id]))
            ->assertOk();

        $this->getJson(route('ajax.leads.messages.index', $lead))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $msg2Id);
    }

    public function test_lead_messages_enforce_rbac_and_tenant_isolation(): void
    {
        ['organization' => $orgA, 'user' => $managerA] = $this->createOrgWithUser(TenantRole::SalesManager->value);
        $rep1 = $this->createOrgWithUser(TenantRole::SalesRep->value)['user'];
        $this->addUserToOrg($orgA, $rep1, TenantRole::SalesRep->value);

        $rep2 = $this->createOrgWithUser(TenantRole::SalesRep->value)['user'];
        $this->addUserToOrg($orgA, $rep2, TenantRole::SalesRep->value);

        $readOnly = $this->createOrgWithUser(TenantRole::ReadOnly->value)['user'];
        $this->addUserToOrg($orgA, $readOnly, TenantRole::ReadOnly->value);

        ['organization' => $orgB, 'user' => $adminB] = $this->createOrgWithUser(TenantRole::OrgAdmin->value);

        $lead = Lead::create([
            'organization_id' => $orgA->id,
            'type' => 'B2C',
            'status' => 'contacted',
            'first_name' => 'Priya',
            'assigned_user_id' => $rep2->id,
        ]);

        // Assigned rep can add a message
        $this->actingAsOrgMember($rep2, $orgA);
        $msgId = $this->postJson(route('ajax.leads.messages.store', $lead), [
            'message' => 'Shared brochure on WhatsApp.',
        ])->assertCreated()->json('data.id');

        // Unassigned rep1 cannot add or delete messages on rep2's lead
        $this->actingAsOrgMember($rep1, $orgA);
        $this->getJson(route('ajax.leads.messages.index', $lead))->assertOk();
        $this->postJson(route('ajax.leads.messages.store', $lead), [
            'message' => 'Unauthorized note',
        ])->assertForbidden();
        $this->deleteJson(route('ajax.leads.messages.destroy', [$lead, $msgId]))->assertForbidden();

        // Read-only user can view but cannot add or delete
        $this->actingAsOrgMember($readOnly, $orgA);
        $this->get(route('leads.show', $lead))
            ->assertOk()
            ->assertSee('Shared brochure on WhatsApp.')
            ->assertDontSee('<form id="js-lead-message-form"', false)
            ->assertDontSee('Save Message');
        $this->postJson(route('ajax.leads.messages.store', $lead), [
            'message' => 'ReadOnly note',
        ])->assertForbidden();
        $this->deleteJson(route('ajax.leads.messages.destroy', [$lead, $msgId]))->assertForbidden();

        // Manager can add a message even after lead is converted
        $lead->update(['status' => 'converted', 'converted_at' => now()]);
        $this->actingAsOrgMember($managerA, $orgA);
        $this->postJson(route('ajax.leads.messages.store', $lead), [
            'message' => 'Deal closure confirmed via WhatsApp.',
            'channel' => 'whatsapp',
            'brief_type' => 'deal_closure',
        ])->assertCreated();

        // Cross-tenant admin cannot view, post, or delete Org A's lead messages
        $this->actingAsOrgMember($adminB, $orgB);
        $this->getJson("/ajax/leads/{$lead->id}/messages")->assertNotFound();
        $this->postJson("/ajax/leads/{$lead->id}/messages", ['message' => 'Cross-tenant'])->assertNotFound();
        $this->deleteJson("/ajax/leads/{$lead->id}/messages/{$msgId}")->assertNotFound();
    }

    public function test_livewire_lead_detail_modal_supports_whatsapp_discussion_messages(): void
    {
        ['organization' => $org, 'user' => $admin] = $this->createOrgWithUser(TenantRole::OrgAdmin->value);
        $this->actingAsOrgMember($admin, $org);

        $lead = Lead::create([
            'organization_id' => $org->id,
            'type' => 'B2B',
            'status' => 'converted',
            'converted_at' => now(),
            'first_name' => 'Vikram',
            'company_name' => 'Vikram Enterprises',
        ]);

        Livewire::actingAs($admin)
            ->test(LeadDetailModal::class)
            ->call('loadLead', $lead->id)
            ->set('messageChannel', 'whatsapp')
            ->set('messageBriefType', 'deal_closure')
            ->set('messageBody', 'Closed annual contract after WhatsApp negotiation.')
            ->call('addMessage')
            ->assertHasNoErrors()
            ->assertSee('Closed annual contract after WhatsApp negotiation.')
            ->assertSee('Deal Closure');

        $activity = Activity::query()
            ->where('activitable_type', Lead::class)
            ->where('activitable_id', $lead->id)
            ->where('action', 'whatsapp')
            ->first();

        $this->assertNotNull($activity);
        $this->assertSame('deal_closure', $activity->metadata['brief_type'] ?? null);

        Livewire::actingAs($admin)
            ->test(LeadDetailModal::class)
            ->call('loadLead', $lead->id)
            ->call('deleteMessage', $activity->id)
            ->assertHasNoErrors()
            ->assertDontSee('Closed annual contract after WhatsApp negotiation.');
    }
}
