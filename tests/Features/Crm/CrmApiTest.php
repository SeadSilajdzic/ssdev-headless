<?php

use Illuminate\Support\Facades\Event;
use Ssdev\Headless\Features\Crm\Activity;
use Ssdev\Headless\Features\Crm\Company;
use Ssdev\Headless\Features\Crm\Contact;
use Ssdev\Headless\Features\Crm\Deal;
use Ssdev\Headless\Features\Crm\Events\DealStageChanged;
use Ssdev\Headless\Features\Crm\Stage;
use Ssdev\Headless\Features\Crm\StageType;
use Workbench\App\Models\User;

use function Pest\Laravel\deleteJson;
use function Pest\Laravel\getJson;
use function Pest\Laravel\json;
use function Pest\Laravel\postJson;
use function Pest\Laravel\putJson;

const CRM_API = '/api/v1/crm';

it('asks every request for a token and crm.view', function (string $path) {
    getJson(CRM_API.$path)->assertUnauthorized();

    apiAs(permittedUser());
    getJson(CRM_API.$path)->assertForbidden();

    apiAs(crmUser());
    getJson(CRM_API.$path)->assertOk();
})->with(['/companies', '/contacts', '/deals', '/tasks', '/stages']);

it('refuses changes without the permission for them', function (string $method, string $path, array $permissions) {
    $company = Company::query()->create(['name' => 'Acme']);
    $contact = Contact::query()->create(['name' => 'Ada']);
    $deal = makeDeal();
    $path = strtr($path, ['{company}' => $company->id, '{contact}' => $contact->id, '{deal}' => $deal->id, '{stage}' => $deal->stage_id]);

    apiAs(crmUser(...$permissions));

    json($method, CRM_API.$path)->assertForbidden();
})->with([
    ['POST', '/companies', ['crm.delete', 'crm.settings']],
    ['PUT', '/companies/{company}', ['crm.delete', 'crm.settings']],
    ['DELETE', '/companies/{company}', ['crm.edit', 'crm.settings']],
    ['POST', '/contacts', ['crm.delete', 'crm.settings']],
    ['PUT', '/contacts/{contact}', ['crm.delete', 'crm.settings']],
    ['DELETE', '/contacts/{contact}', ['crm.edit', 'crm.settings']],
    ['POST', '/deals', ['crm.delete', 'crm.settings']],
    ['PUT', '/deals/{deal}', ['crm.delete', 'crm.settings']],
    ['PUT', '/deals/{deal}/stage', ['crm.delete', 'crm.settings']],
    ['DELETE', '/deals/{deal}', ['crm.edit', 'crm.settings']],
    ['POST', '/activities', ['crm.delete', 'crm.settings']],
    ['POST', '/stages', ['crm.edit', 'crm.delete']],
    ['PUT', '/stages/order', ['crm.edit', 'crm.delete']],
    ['PUT', '/stages/{stage}', ['crm.edit', 'crm.delete']],
    ['DELETE', '/stages/{stage}', ['crm.edit', 'crm.delete']],
]);

it('creates, changes and deletes a company and keeps its contacts and deals', function () {
    apiAs(crmAdmin());

    $id = postJson(CRM_API.'/companies', ['name' => 'Acme', 'website' => 'https://acme.test'])->assertCreated()->json('data.id');
    $contact = Contact::query()->create(['name' => 'Ada', 'company_id' => $id]);
    $deal = makeDeal(['company_id' => $id]);
    postJson(CRM_API.'/activities', ['subject_type' => 'company', 'subject_id' => $id, 'type' => 'note', 'body' => 'Met at a fair.'])->assertCreated();

    // A field left out becomes empty, as PUT replaces the record.
    putJson(CRM_API."/companies/{$id}", ['name' => 'Acme Corp'])->assertOk()->assertJsonPath('data.name', 'Acme Corp')->assertJsonPath('data.website', null);
    deleteJson(CRM_API."/companies/{$id}")->assertNoContent();

    expect(Company::query()->count())->toBe(0)
        ->and(Activity::query()->count())->toBe(0)
        ->and($contact->fresh()->company_id)->toBeNull()
        ->and($deal->fresh()->company_id)->toBeNull();
});

it('takes only web addresses as a website', function (string $website) {
    apiAs(crmAdmin());

    postJson(CRM_API.'/companies', ['name' => 'Acme', 'website' => $website])->assertJsonValidationErrorFor('website');
})->with(['javascript:alert(1)', 'data:text/html,x', 'ftp://acme.test', 'acme.test']);

it('gives a record only to people who can open the CRM', function () {
    $colleague = crmUser();
    $customer = User::factory()->create();
    $blocked = crmUser();
    $blocked->delete();
    apiAs(crmAdmin());

    postJson(CRM_API.'/contacts', ['name' => 'Ada', 'owner_id' => $customer->id])->assertJsonValidationErrorFor('owner_id');
    postJson(CRM_API.'/contacts', ['name' => 'Ada', 'owner_id' => $blocked->id])->assertJsonValidationErrorFor('owner_id');
    $id = postJson(CRM_API.'/contacts', ['name' => 'Ada', 'owner_id' => $colleague->id])->assertCreated()->assertJsonPath('data.owner.id', $colleague->id)->json('data.id');

    // Whoever has it already keeps it, also after losing access.
    $colleague->syncPermissions([]);
    putJson(CRM_API."/contacts/{$id}", ['name' => 'Ada L.', 'owner_id' => $colleague->id])->assertOk();
});

it('leaves records without an owner when the account is deleted', function () {
    $owner = crmUser();
    $contact = Contact::query()->create(['name' => 'Ada', 'owner_id' => $owner->id]);

    $owner->forceDelete();

    expect($contact->fresh()->owner_id)->toBeNull();
});

it('puts a new deal into the first open stage and closes it when it is won', function () {
    Event::fake([DealStageChanged::class]);
    $admin = apiAs(crmAdmin());
    $won = stageOf(StageType::Won);
    $open = stageOf(StageType::Open);

    $id = postJson(CRM_API.'/deals', ['title' => 'Website', 'amount' => 99.9])->assertCreated()
        ->assertJsonPath('data.amount', '99.90')
        ->assertJsonPath('data.currency', 'EUR')
        ->assertJsonPath('data.stage.id', $open->id)
        ->assertJsonPath('data.closed_at', null)
        ->json('data.id');

    expect(putJson(CRM_API."/deals/{$id}/stage", ['stage_id' => $won->id])->assertOk()->json('data.closed_at'))->not->toBeNull();
    putJson(CRM_API."/deals/{$id}/stage", ['stage_id' => $won->id])->assertOk();
    putJson(CRM_API."/deals/{$id}/stage", ['stage_id' => $open->id])->assertOk()->assertJsonPath('data.closed_at', null);

    Event::assertDispatchedTimes(DealStageChanged::class, 2);
    Event::assertDispatched(DealStageChanged::class, fn (DealStageChanged $event) => $event->to->is($won) && $event->from->is($open) && $event->actor->is($admin));
});

it('refuses amounts it cannot store exactly', function (mixed $amount) {
    apiAs(crmAdmin());

    postJson(CRM_API.'/deals', ['title' => 'Website', 'amount' => $amount])->assertJsonValidationErrorFor('amount');
})->with([-1, '1.234', '99999999999999', 'a lot']);

it('filters deals by status, stage, owner and company', function () {
    $me = apiAs(crmAdmin());
    $company = Company::query()->create(['name' => 'Acme']);
    makeDeal(['title' => 'Mine', 'owner_id' => $me->id]);
    makeDeal(['title' => 'Company', 'company_id' => $company->id]);
    makeDeal(['title' => 'Won'], stageOf(StageType::Won)->id);

    $titles = fn (string $query): array => getJson(CRM_API."/deals?sort=title&{$query}")->assertOk()->json('data.*.title');

    expect($titles('owner=me'))->toBe(['Mine'])
        ->and($titles("owner={$me->id}"))->toBe(['Mine'])
        ->and($titles("company={$company->id}"))->toBe(['Company'])
        ->and($titles('status=won'))->toBe(['Won'])
        ->and($titles('status=open'))->toBe(['Company', 'Mine'])
        ->and($titles('search=WEB'))->toBe([])
        ->and($titles('search=wo'))->toBe(['Won']);
});

it('sorts deals without a close date last', function () {
    apiAs(crmAdmin());
    makeDeal(['title' => 'Someday']);
    makeDeal(['title' => 'Later', 'expected_close_on' => '2027-02-01']);
    makeDeal(['title' => 'Soon', 'expected_close_on' => '2027-01-01']);

    getJson(CRM_API.'/deals')->assertJsonPath('data.*.title', ['Soon', 'Later', 'Someday']);
    getJson(CRM_API.'/deals?direction=desc&sort=expected_close_on')->assertJsonPath('data.*.title', ['Later', 'Soon', 'Someday']);
});

it('lists your own open tasks unless asked for others', function () {
    $me = apiAs(crmAdmin());
    $colleague = crmUser();
    $deal = makeDeal();
    $task = fn (string $body, array $extra = []) => postJson(CRM_API.'/activities', ['subject_type' => 'deal', 'subject_id' => $deal->id, 'type' => 'task', 'body' => $body, ...$extra])->assertCreated()->json('data.id');

    $task('Call back', ['due_on' => today()->subDay()->toDateString()]);
    $task('Theirs', ['assignee_id' => $colleague->id]);
    $done = $task('Old');
    putJson(CRM_API."/activities/{$done}/completion")->assertOk();

    getJson(CRM_API.'/tasks')->assertJsonPath('data.*.body', ['Call back'])->assertJsonPath('data.0.overdue', true)->assertJsonPath('data.0.assignee.id', $me->id)->assertJsonPath('data.0.subject.name', 'Website');
    getJson(CRM_API.'/tasks?assignee=all')->assertJsonCount(2, 'data');
    getJson(CRM_API.'/tasks?status=completed')->assertJsonPath('data.*.body', ['Old']);

    deleteJson(CRM_API."/activities/{$done}/completion")->assertOk()->assertJsonPath('data.completed_at', null);
});

it('keeps due dates and completion to tasks', function () {
    apiAs(crmAdmin());
    $note = ['subject_type' => 'deal', 'subject_id' => makeDeal()->id, 'type' => 'note', 'body' => 'Hi'];

    postJson(CRM_API.'/activities', [...$note, 'due_on' => '2027-01-01'])->assertJsonValidationErrorFor('due_on');
    $id = postJson(CRM_API.'/activities', $note)->assertCreated()->json('data.id');
    putJson(CRM_API."/activities/{$id}/completion")->assertJsonValidationErrorFor('activity');
});

it('lets authors delete their own activities and crm.delete everyone\'s', function () {
    $author = crmUser('crm.edit');
    $other = crmUser('crm.edit');
    $deal = makeDeal();
    $add = fn (): int => postJson(CRM_API.'/activities', ['subject_type' => 'deal', 'subject_id' => $deal->id, 'type' => 'note', 'body' => 'Hi'])->assertCreated()->json('data.id');

    apiAs($author);
    [$first, $second] = [$add(), $add()];
    deleteJson(CRM_API."/activities/{$first}")->assertNoContent();

    apiAs($other);
    getJson(CRM_API."/activities?subject_type=deal&subject_id={$deal->id}")->assertJsonPath('data.0.can_delete', false);
    deleteJson(CRM_API."/activities/{$second}")->assertForbidden();

    apiAs(crmUser('crm.delete'));
    deleteJson(CRM_API."/activities/{$second}")->assertNoContent();
});

it('answers 404 for activities of a record that does not exist', function () {
    apiAs(crmAdmin());

    postJson(CRM_API.'/activities', ['subject_type' => 'deal', 'subject_id' => 999, 'type' => 'note', 'body' => 'Hi'])->assertNotFound();
});

it('creates the default stages once', function () {
    apiAs(crmUser());

    getJson(CRM_API.'/stages')->assertJsonPath('data.*.name', ['Lead', 'Qualified', 'Proposal', 'Negotiation', 'Won', 'Lost']);
    getJson(CRM_API.'/stages')->assertJsonCount(6, 'data');
});

it('adds, renames and reorders stages', function () {
    apiAs(crmAdmin());
    $ids = getJson(CRM_API.'/stages')->json('data.*.id');

    $demo = postJson(CRM_API.'/stages', ['name' => 'Demo', 'type' => 'open'])->assertCreated()->assertJsonPath('data.position', 7)->json('data.id');
    postJson(CRM_API.'/stages', ['name' => 'demo', 'type' => 'open'])->assertJsonValidationErrorFor('name');
    putJson(CRM_API."/stages/{$demo}", ['name' => 'Demo'])->assertOk();
    putJson(CRM_API."/stages/{$demo}", ['name' => 'Demo', 'type' => 'won'])->assertJsonValidationErrorFor('type');

    putJson(CRM_API.'/stages/order', ['stages' => [$demo, $ids[1]]])->assertOk()->assertJsonPath('data.*.name', ['Demo', 'Qualified', 'Lead', 'Proposal', 'Negotiation', 'Won', 'Lost']);
});

it('keeps stages that deals or the board still need', function () {
    apiAs(crmAdmin());
    $deal = makeDeal();

    deleteJson(CRM_API."/stages/{$deal->stage_id}")->assertJsonValidationErrorFor('stage');
    deleteJson(CRM_API.'/stages/'.stageOf(StageType::Won)->id)->assertJsonValidationErrorFor('stage');

    $deal->delete();
    deleteJson(CRM_API."/stages/{$deal->stage_id}")->assertNoContent();
    expect(Stage::query()->count())->toBe(5)->and(Deal::query()->count())->toBe(0);
});

it('stops at twenty stages', function () {
    apiAs(crmAdmin());
    stageOf(StageType::Open);
    foreach (range(7, 20) as $position) {
        Stage::query()->create(['name' => "Stage {$position}", 'type' => StageType::Open, 'position' => $position]);
    }

    postJson(CRM_API.'/stages', ['name' => 'One more', 'type' => 'open'])->assertJsonValidationErrorFor('name');
});
