<?php

use Ssdev\ApiContracts\Testing\InteractsWithApiContract;
use Ssdev\Headless\Features\Crm\Company;
use Ssdev\Headless\Features\Crm\Contact;
use Ssdev\Headless\Features\Crm\StageType;

use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\putJson;

uses(InteractsWithApiContract::class);

beforeEach(function () {
    config(['api-contract.snapshot_dir' => packageSnapshotDirectory(), 'api-contract.strict' => true]);
    $this->owner = apiAs(crmAdmin());
    $this->company = Company::query()->create(['name' => 'Acme', 'website' => 'https://acme.test', 'email' => 'hi@acme.test', 'phone' => '1', 'address' => 'Main St 1', 'city' => 'Sarajevo', 'country' => 'BA', 'owner_id' => $this->owner->id]);
    $this->contact = Contact::query()->create(['name' => 'Ada', 'email' => 'ada@acme.test', 'phone' => '1', 'job_title' => 'CTO', 'company_id' => $this->company->id, 'owner_id' => $this->owner->id]);
    $this->deal = makeDeal(['company_id' => $this->company->id, 'contact_id' => $this->contact->id, 'owner_id' => $this->owner->id, 'expected_close_on' => '2027-01-01'], stageOf(StageType::Won)->id);
});

it('GET crm lists match their contracts', function (string $path) {
    $this->assertMatchesApiContract("GET_api_v1_crm_{$path}", getJson("/api/v1/crm/{$path}")->assertOk()->json());
})->with(['companies', 'contacts', 'deals', 'stages']);

it('single crm records match their contracts', function () {
    $this->assertMatchesApiContract('GET_api_v1_crm_companies_show', getJson("/api/v1/crm/companies/{$this->company->id}")->assertOk()->json());
    $this->assertMatchesApiContract('GET_api_v1_crm_contacts_show', getJson("/api/v1/crm/contacts/{$this->contact->id}")->assertOk()->json());
    $this->assertMatchesApiContract('GET_api_v1_crm_deals_show', getJson("/api/v1/crm/deals/{$this->deal->id}")->assertOk()->json());
});

it('created crm records match their contracts', function () {
    $people = ['email' => 'x@acme.test', 'phone' => '1', 'owner_id' => $this->owner->id];

    $this->assertMatchesApiContract('POST_api_v1_crm_companies', postJson('/api/v1/crm/companies', [...$people, 'name' => 'Globex', 'website' => 'https://globex.test', 'address' => 'A', 'city' => 'B', 'country' => 'C'])->assertCreated()->json());
    $this->assertMatchesApiContract('POST_api_v1_crm_contacts', postJson('/api/v1/crm/contacts', [...$people, 'name' => 'Grace', 'job_title' => 'CEO', 'company_id' => $this->company->id])->assertCreated()->json());
    $this->assertMatchesApiContract('POST_api_v1_crm_deals', postJson('/api/v1/crm/deals', ['title' => 'App', 'amount' => 10, 'contact_id' => $this->contact->id, 'company_id' => $this->company->id, 'owner_id' => $this->owner->id, 'expected_close_on' => '2027-01-01', 'stage_id' => stageOf(StageType::Won)->id])->assertCreated()->json());
    $this->assertMatchesApiContract('POST_api_v1_crm_stages', postJson('/api/v1/crm/stages', ['name' => 'Demo', 'type' => 'open'])->assertCreated()->json());
});

it('changed crm records match their contracts', function () {
    $lost = stageOf(StageType::Lost)->id;

    $this->assertMatchesApiContract('PUT_api_v1_crm_deals_show_stage', putJson("/api/v1/crm/deals/{$this->deal->id}/stage", ['stage_id' => $lost])->assertOk()->json());
    $this->assertMatchesApiContract('PUT_api_v1_crm_stages_show', putJson("/api/v1/crm/stages/{$lost}", ['name' => 'Gone'])->assertOk()->json());
});

it('crm activities and tasks match their contracts', function () {
    $task = postJson('/api/v1/crm/activities', ['subject_type' => 'deal', 'subject_id' => $this->deal->id, 'type' => 'task', 'body' => 'Call', 'due_on' => '2027-01-01'])->assertCreated()->json();

    $this->assertMatchesApiContract('POST_api_v1_crm_activities', $task);
    $this->assertMatchesApiContract('GET_api_v1_crm_activities', getJson("/api/v1/crm/activities?subject_type=deal&subject_id={$this->deal->id}")->assertOk()->json());
    $this->assertMatchesApiContract('GET_api_v1_crm_tasks', getJson('/api/v1/crm/tasks')->assertOk()->json());
    $this->assertMatchesApiContract('PUT_api_v1_crm_activities_show_completion', putJson("/api/v1/crm/activities/{$task['data']['id']}/completion")->assertOk()->json());
});
