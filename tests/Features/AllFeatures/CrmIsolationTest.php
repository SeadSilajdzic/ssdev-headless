<?php

use Illuminate\Support\Facades\DB;
use Ssdev\Headless\Features\Crm\Activity;
use Ssdev\Headless\Features\Crm\ActivityService;
use Ssdev\Headless\Features\Crm\Company;
use Ssdev\Headless\Features\Crm\Contact;
use Ssdev\Headless\Features\Crm\CrmPermission;
use Ssdev\Headless\Features\Crm\Deal;
use Ssdev\Headless\Features\Teams\TeamService;
use Ssdev\Headless\Features\Tenancy\Tenant;
use Ssdev\Headless\Features\Tenancy\TenantDeletionService;
use Ssdev\Headless\Features\Tenancy\TenantOwnerPermissions;
use Ssdev\Headless\Permissions\ActiveMembers;
use Ssdev\Headless\Permissions\PermissionSynchronizer;
use Workbench\App\Models\TenantUser;

use function Pest\Laravel\deleteJson;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\putJson;

beforeEach(function () {
    app(PermissionSynchronizer::class)->sync();
    $this->acme = makeTenant('acme');
    $this->globex = makeTenant('globex');
    $this->owner = tenantUser($this->acme);
    $this->acme->execute(fn () => app(TenantOwnerPermissions::class)->grant($this->owner));
});

/**
 * A company with a contact, a deal and a note, inside the tenant.
 */
function crmRecords(Tenant $tenant): Company
{
    return $tenant->execute(function (): Company {
        $company = Company::query()->create(['name' => 'Customer']);
        Contact::query()->create(['name' => 'Ada', 'company_id' => $company->id]);
        $deal = makeDeal(['company_id' => $company->id]);
        app(ActivityService::class)->add(TenantUser::factory()->create(), $deal, ['type' => 'note', 'body' => 'Hi']);

        return $company;
    });
}

it('hides another tenant\'s records and refuses links to them', function () {
    $theirs = crmRecords($this->globex);
    [$contact, $deal, $activity, $stage] = $this->globex->execute(fn () => [Contact::query()->firstOrFail(), Deal::query()->firstOrFail(), Activity::query()->firstOrFail(), Deal::query()->firstOrFail()->stage_id]);
    apiAs($this->owner);
    $url = fn (string $path): string => tenantUrl($this->acme, "api/v1/crm/{$path}");

    foreach (['companies', 'contacts', 'deals', 'tasks?assignee=all'] as $list) {
        getJson($url($list))->assertOk()->assertJsonCount(0, 'data');
    }

    getJson($url("companies/{$theirs->id}"))->assertNotFound();
    putJson($url("contacts/{$contact->id}"), ['name' => 'Mine now'])->assertNotFound();
    deleteJson($url("deals/{$deal->id}"))->assertNotFound();
    deleteJson($url("activities/{$activity->id}"))->assertNotFound();
    deleteJson($url("stages/{$stage}"))->assertNotFound();
    getJson($url("activities?subject_type=deal&subject_id={$deal->id}"))->assertNotFound();
    postJson($url('contacts'), ['name' => 'Eve', 'company_id' => $theirs->id])->assertJsonValidationErrorFor('company_id');
    postJson($url('deals'), ['title' => 'X', 'stage_id' => $stage, 'contact_id' => $contact->id])->assertJsonValidationErrors(['stage_id', 'contact_id']);
});

it('gives every tenant stages of its own', function () {
    apiAs($this->owner);
    $names = getJson(tenantUrl($this->acme, 'api/v1/crm/stages'))->assertJsonCount(6, 'data')->json('data.*.id');

    $theirs = $this->globex->execute(fn () => makeDeal()->stage_id);

    expect($names)->not->toContain($theirs)->and(DB::table('crm_stages')->count())->toBe(12);
});

it('refuses an owner from another tenant', function () {
    $stranger = tenantUser($this->globex);
    $this->globex->execute(fn () => app(TenantOwnerPermissions::class)->grant($stranger));
    apiAs($this->owner);

    postJson(tenantUrl($this->acme, 'api/v1/crm/contacts'), ['name' => 'Ada', 'owner_id' => $stranger->id])->assertJsonValidationErrorFor('owner_id');
});

it('deletes a tenant\'s records with the tenant and nobody else\'s', function () {
    crmRecords($this->acme);
    crmRecords($this->globex);

    app(TenantDeletionService::class)->delete(tenantsManager(), $this->acme);

    foreach (['crm_companies', 'crm_contacts', 'crm_deals', 'crm_activities'] as $table) {
        expect(DB::table($table)->pluck('tenant_id')->unique()->all())->toBe([$this->globex->id]);
    }
    expect(DB::table('crm_stages')->count())->toBe(6);
});

it('gives nobody the CRM through a role in their own team', function () {
    $user = TenantUser::factory()->create();
    $team = app(TeamService::class)->create($user, 'Mine');
    setPermissionsTeamId($team->id);
    $user->givePermissionTo('crm.view');
    $user = $user->fresh();
    apiAs($user);

    getJson('/api/v1/crm/deals')->assertForbidden();
    expect(app(ActiveMembers::class)->with(CrmPermission::View, TenantUser::factory()->create())->contains($user))->toBeFalse();
});

it('drops blocked people from the owners', function () {
    $blocked = tenantUser($this->acme);
    $this->acme->execute(function () use ($blocked): void {
        app(TenantOwnerPermissions::class)->grant($blocked);
        expect(app(ActiveMembers::class)->with(CrmPermission::View, $this->owner))->toHaveCount(2);

        $blocked->forceFill(['blocked_at' => now()])->save();
        expect(app(ActiveMembers::class)->with(CrmPermission::View, $this->owner))->toHaveCount(1);
    });
});
