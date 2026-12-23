<?php

use Inertia\Testing\AssertableInertia;
use Ssdev\Headless\Features\Crm\Company;
use Ssdev\Headless\Features\Crm\Contact;
use Ssdev\Headless\Features\Crm\CrmModule;
use Ssdev\Headless\Features\Crm\StageType;
use Ssdev\Headless\Support\Flash;
use Workbench\App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

it('publishes one migration', function () {
    expect((new CrmModule)->migrations()[CrmModule::MIGRATION])->toBeFile();
});

it('renders every page', function (string $route, string $page) {
    actingAs(crmAdmin())->get(route($route))->assertOk()->assertInertia(fn (AssertableInertia $inertia) => $inertia->component(headlessPage($page), false));
})->with([
    ['headless.crm.deals.board', 'Crm/Deals/Board'],
    ['headless.crm.deals.index', 'Crm/Deals/Index'],
    ['headless.crm.deals.create', 'Crm/Deals/Create'],
    ['headless.crm.contacts.index', 'Crm/Contacts/Index'],
    ['headless.crm.contacts.create', 'Crm/Contacts/Create'],
    ['headless.crm.companies.index', 'Crm/Companies/Index'],
    ['headless.crm.companies.create', 'Crm/Companies/Create'],
    ['headless.crm.tasks.index', 'Crm/Tasks/Index'],
    ['headless.crm.stages.index', 'Crm/Stages/Index'],
]);

it('keeps guests and people without crm.view out', function () {
    get(route('headless.crm.deals.board'))->assertRedirect(route('login'));
    actingAs(permittedUser())->get(route('headless.crm.deals.board'))->assertForbidden();
    actingAs(crmUser())->get(route('headless.crm.deals.create'))->assertForbidden();
    actingAs(crmUser('crm.edit'))->get(route('headless.crm.stages.index'))->assertForbidden();
});

it('shows the navigation to those who can use it', function () {
    expect(navigationKeys(crmAdmin()))->toContain('crm-deals', 'crm-contacts', 'crm-companies', 'crm-tasks', 'crm-stages')
        ->and(navigationKeys(crmUser()))->toContain('crm-deals')->not->toContain('crm-stages')
        ->and(navigationKeys(permittedUser()))->not->toContain('crm-deals');
});

it('adds up each stage on the board', function () {
    makeDeal(['amount' => '100.10']);
    makeDeal(['amount' => '200.20']);
    makeDeal(['title' => 'Other', 'amount' => '5'], stageOf(StageType::Won)->id);

    actingAs(crmUser())->get(route('headless.crm.deals.board'))->assertInertia(fn (AssertableInertia $page) => $page
        ->has('columns', 6)
        ->where('columns.0.count', 2)
        ->where('columns.0.total', '300.30')
        ->has('columns.0.deals', 2)
        ->where('columns.0.deals.0.stage.name', 'Lead')
        ->where('columns.1.total', '0.00')
        ->where('columns.4.total', '5.00'));

    actingAs(crmUser())->get(route('headless.crm.deals.board', ['search' => 'other']))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('columns.0.count', 0)
        ->where('columns.4.count', 1));
});

it('creates a contact from the page and shows it with its deals and activities', function () {
    $admin = crmAdmin();
    $company = Company::query()->create(['name' => 'Acme']);

    actingAs($admin)->get(route('headless.crm.contacts.create', ['company' => $company->id]))->assertInertia(fn (AssertableInertia $page) => $page->where('preset.company.name', 'Acme'));
    $response = actingAs($admin)->post(route('headless.crm.contacts.store'), ['name' => 'Ada', 'company_id' => $company->id, 'owner_id' => $admin->id]);

    $contact = Contact::query()->firstOrFail();
    $response->assertRedirect(route('headless.crm.contacts.show', $contact->id))->assertSessionHas(Flash::SUCCESS);
    makeDeal(['contact_id' => $contact->id]);
    actingAs($admin)->post(route('headless.crm.activities.store'), ['subject_type' => 'contact', 'subject_id' => $contact->id, 'type' => 'call', 'body' => 'Rang'])->assertSessionHas(Flash::SUCCESS);

    actingAs($admin)->get(route('headless.crm.contacts.show', $contact->id))->assertInertia(fn (AssertableInertia $page) => $page
        ->component(headlessPage('Crm/Contacts/Show'), false)
        ->where('contact.company.name', 'Acme')
        ->has('deals', 1)
        ->where('activities.data.0.body', 'Rang')
        ->where('activities.data.0.author.name', $admin->name));
    actingAs($admin)->get(route('headless.crm.companies.show', $company->id))->assertInertia(fn (AssertableInertia $page) => $page
        ->component(headlessPage('Crm/Companies/Show'), false)
        ->where('contacts.0.name', 'Ada'));
});

it('fills a new deal from the contact it was opened from', function () {
    $company = Company::query()->create(['name' => 'Acme']);
    $contact = Contact::query()->create(['name' => 'Ada', 'company_id' => $company->id]);

    actingAs(crmAdmin())->get(route('headless.crm.deals.create', ['contact' => $contact->id]))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('preset.contact.name', 'Ada')
        ->where('preset.company.name', 'Acme'));
});

it('moves and deletes a deal from its page', function () {
    $admin = crmAdmin();
    $deal = makeDeal();

    actingAs($admin)->get(route('headless.crm.deals.show', $deal->id))->assertInertia(fn (AssertableInertia $page) => $page->component(headlessPage('Crm/Deals/Show'), false)->has('stages', 6));
    actingAs($admin)->put(route('headless.crm.deals.stage.update', $deal->id), ['stage_id' => stageOf(StageType::Lost)->id])->assertSessionHas(Flash::SUCCESS, 'Deal moved to Lost.');
    actingAs($admin)->delete(route('headless.crm.deals.destroy', $deal->id))->assertRedirect(route('headless.crm.deals.index'));

    actingAs($admin)->get(route('headless.crm.deals.show', $deal->id))->assertNotFound();
});

it('suggests records by name without anything else about them', function () {
    Company::query()->create(['name' => 'Acme', 'phone' => '123']);
    $globex = Company::query()->create(['name' => 'Globex']);

    actingAs(crmUser())->getJson(route('headless.crm.companies.suggest', ['search' => 'GLO']))->assertOk()->assertExactJson(['data' => [['id' => $globex->id, 'name' => 'Globex']]]);
});

it('offers only people with access as owners', function () {
    $colleague = crmUser();
    User::factory()->create(['name' => 'A customer']);

    actingAs(crmAdmin())->get(route('headless.crm.contacts.create'))->assertInertia(fn (AssertableInertia $page) => $page
        ->has('members', 2)
        ->where('members', fn ($members) => collect($members)->contains('id', $colleague->id)));
});

it('sends the CRM texts to the browser', function () {
    actingAs(crmUser())->get(route('headless.crm.contacts.index'))->assertInertia(fn (AssertableInertia $page) => $page->where('headless.translations.crm.contacts.title', 'Contacts'));
});

it('marks the deals item active on every deal page', function (string $route) {
    $deal = makeDeal();

    actingAs(crmAdmin())->get(route($route, $route === 'headless.crm.deals.show' ? $deal->id : []))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('headless.navigation', fn ($sections) => collect($sections)->flatMap(fn ($section) => $section['items'])->where('active', true)->pluck('key')->all() === ['crm-deals']));
})->with(['headless.crm.deals.board', 'headless.crm.deals.index', 'headless.crm.deals.show']);
