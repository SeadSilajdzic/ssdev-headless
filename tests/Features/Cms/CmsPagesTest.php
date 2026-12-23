<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Ssdev\Headless\Features\Cms\CmsModule;
use Ssdev\Headless\Features\Cms\Entry;
use Ssdev\Headless\Features\Cms\EntryType;
use Ssdev\Headless\Features\Cms\Media;
use Ssdev\Headless\Support\Flash;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\delete;
use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\post;
use function Pest\Laravel\put;

beforeEach(fn () => Storage::fake('public'));

it('publishes one migration', function () {
    expect((new CmsModule)->migrations()[CmsModule::MIGRATION])->toBeFile();
});

it('renders every staff page', function (string $route, string $page) {
    actingAs(cmsAdmin())->get(route($route))->assertOk()->assertInertia(fn (AssertableInertia $inertia) => $inertia->component(headlessPage($page), false));
})->with([
    ['headless.cms.pages.index', 'Cms/Entries/Index'],
    ['headless.cms.pages.create', 'Cms/Entries/Edit'],
    ['headless.cms.posts.index', 'Cms/Entries/Index'],
    ['headless.cms.posts.create', 'Cms/Entries/Edit'],
    ['headless.cms.media.index', 'Cms/Media/Index'],
]);

it('keeps guests and people without permission out', function () {
    get(route('headless.cms.pages.index'))->assertRedirect(route('login'));
    actingAs(permittedUser())->get(route('headless.cms.pages.index'))->assertForbidden();
    $viewer = permittedUser('cms.view');
    actingAs($viewer)->get(route('headless.cms.pages.create'))->assertForbidden();
    expect(navigationKeys($viewer))->toContain('cms-pages', 'cms-posts', 'cms-media')
        ->and(navigationKeys(permittedUser()))->not->toContain('cms-pages');
});

it('writes, publishes, changes, restores and deletes from the pages', function () {
    actingAs(cmsAdmin());
    post(route('headless.cms.media.store'), ['image' => UploadedFile::fake()->image('a.jpg')])->assertSessionHas(Flash::SUCCESS);
    $media = Media::query()->sole();
    put(route('headless.cms.media.update', $media->id), ['alt' => 'Door'])->assertSessionHas(Flash::SUCCESS);
    getJson(route('headless.cms.media.options'))->assertJsonPath('data.0.alt', 'Door');

    post(route('headless.cms.pages.store'), ['title' => 'Contact', 'body' => 'One', 'cover_id' => $media->id, 'menu_position' => '1'])->assertSessionHasNoErrors();
    $entry = Entry::query()->sole();
    put(route('headless.cms.pages.publication.update', $entry->id))->assertSessionHas(Flash::SUCCESS, 'Published.');
    put(route('headless.cms.pages.update', $entry->id), ['title' => 'Contact', 'body' => 'Two', 'cover_id' => $media->id])->assertSessionHas(Flash::SUCCESS);
    post(route('headless.cms.pages.revisions.restore', [$entry->id, $entry->revisions()->sole()->id]))->assertSessionHas(Flash::SUCCESS);
    expect($entry->refresh()->body)->toBe('One');

    delete(route('headless.cms.media.destroy', $media->id))->assertSessionHasErrors('media');
    delete(route('headless.cms.pages.publication.destroy', $entry->id))->assertSessionHas(Flash::SUCCESS);
    delete(route('headless.cms.pages.destroy', $entry->id))->assertRedirect(route('headless.cms.pages.index'));
    delete(route('headless.cms.media.destroy', $media->id))->assertSessionHas(Flash::SUCCESS);
});

it('shows visitors only what is published', function () {
    $admin = cmsAdmin();
    makeEntry(EntryType::Post, $admin, ['title' => 'Old'], '-2 days');
    makeEntry(EntryType::Post, $admin, ['title' => 'New'], '-1 day');
    makeEntry(EntryType::Post, $admin, ['title' => 'Draft']);
    makeEntry(EntryType::Post, $admin, ['title' => 'Later'], '+1 day');
    makeEntry(EntryType::Page, $admin, ['title' => 'Second', 'menu_position' => 2], '-1 day');
    makeEntry(EntryType::Page, $admin, ['title' => 'First', 'menu_position' => 1], '-1 day');
    makeEntry(EntryType::Page, $admin, ['title' => 'Hidden', 'menu_position' => 1]);
    makeEntry(EntryType::Page, $admin, ['title' => 'Unlisted'], '-1 day');

    get(route('headless.cms.public.blog'))->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->component(headlessPage('Cms/Public/Blog'), false)
        ->where('posts.data', fn ($posts) => $posts->pluck('title')->all() === ['New', 'Old'])
        ->where('menu', fn ($menu) => $menu->pluck('title')->all() === ['First', 'Second']));
    get(route('headless.cms.public.pages.show', 'unlisted'))->assertOk();
    get(route('headless.cms.public.posts.show', 'draft'))->assertNotFound();
    get(route('headless.cms.public.posts.show', 'later'))->assertNotFound();
    actingAs(permittedUser())->get(route('headless.cms.public.posts.show', 'draft'))->assertNotFound();
    getJson('/api/v1/cms/public/posts')->assertJsonCount(2, 'data');
    getJson('/api/v1/cms/public/posts/draft')->assertNotFound();
    getJson('/api/v1/cms/public/menu')->assertExactJson(['data' => [['title' => 'First', 'slug' => 'first'], ['title' => 'Second', 'slug' => 'second']]]);
});

it('previews a draft for people who work on the site and names no author to visitors', function () {
    $admin = cmsAdmin();
    makeEntry(EntryType::Post, $admin, ['title' => 'Draft']);
    actingAs(permittedUser('cms.view'))->get(route('headless.cms.public.posts.show', 'draft'))->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->component(headlessPage('Cms/Public/Show'), false)
        ->where('isPreview', true)
        ->where('entry.html', "<p>Hello</p>\n")
        ->missing('entry.author')
        ->missing('entry.id'));
});

it('locks a published entry for people who may only edit drafts', function () {
    $entry = makeEntry(EntryType::Page, cmsAdmin(), publishedAt: '-1 day');
    actingAs(permittedUser('cms.view', 'cms.edit'));

    get(route('headless.cms.pages.edit', $entry->id))->assertInertia(fn (AssertableInertia $page) => $page->where('can.edit', false));
    put(route('headless.cms.pages.update', $entry->id), ['title' => 'X'])->assertForbidden();
});
