<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Ssdev\Headless\Features\Cms\Entry;
use Ssdev\Headless\Features\Cms\EntryService;
use Ssdev\Headless\Features\Cms\EntryStatus;
use Ssdev\Headless\Features\Cms\EntryType;
use Ssdev\Headless\Features\Cms\MediaLibrary;
use Ssdev\Headless\Features\Cms\TextRenderer;

use function Pest\Laravel\deleteJson;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\putJson;

beforeEach(function () {
    Storage::fake('public');
    $this->admin = cmsAdmin();
});

it('shows HTML in a text as text and drops dangerous links', function (string $markdown, string $forbidden) {
    expect(app(TextRenderer::class)->toHtml($markdown))->not->toContain($forbidden);
})->with([
    ['<script>alert(1)</script>', '<script'],
    ['Hi <img src=x onerror=alert(1)>', '<img'],
    ["<div\nonclick=alert(1)>x</div>", '<div'],
    ['[x](javascript:alert(1))', 'javascript:'],
    ['[x](JaVaScRiPt:alert(1))', 'alert(1)"'],
    ['[x](data:text/html;base64,PHNjcmlwdD4=)', 'data:text'],
    ['![x](javascript:alert(1))', 'javascript:'],
    ['<javascript:alert(1)>', 'href="javascript:'],
    ["[x][a]\n\n[a]: vbscript:x", 'vbscript:'],
    ['![a" onerror="alert(1)](https://example.com/a.png)', '" onerror="'],
]);

it('formats Markdown and puts images in by number', function () {
    $media = app(MediaLibrary::class)->add(UploadedFile::fake()->image('a.jpg'), 'A "red" door');
    $html = app(TextRenderer::class)->toHtml("## Title\n\n**bold**\n\n![](media:{$media->id})\n\n![own](media:{$media->id})\n\n![gone](media:999999)\n\n| a |\n| - |\n| b |");

    expect($html)->toContain('<h2>Title</h2>', '<strong>bold</strong>', '<table>', 'src="'.app(MediaLibrary::class)->url($media).'" alt="A &quot;red&quot; door"', 'alt="own"')
        ->not->toContain('media:', 'gone')
        ->and(app(TextRenderer::class)->toHtml(null))->toBe('');
});

it('survives deeply nested text', function () {
    expect(app(TextRenderer::class)->toHtml(str_repeat('> ', 5000).'x'))->toBeString();
});

it('goes from draft over scheduled to published on its own', function () {
    $entry = makeEntry(EntryType::Post, $this->admin);
    expect($entry->status())->toBe(EntryStatus::Draft);

    app(EntryService::class)->publish($entry, now()->addHour());
    expect($entry->refresh()->status())->toBe(EntryStatus::Scheduled);
    getJson('/api/v1/cms/public/posts/about-us')->assertNotFound();

    $this->travel(61)->minutes();
    expect($entry->status())->toBe(EntryStatus::Published);
    getJson('/api/v1/cms/public/posts/about-us')->assertOk();
});

it('keeps the moment of publishing when the time comes from another timezone', function () {
    config(['app.timezone' => 'Europe/Sarajevo']);
    date_default_timezone_set('Europe/Sarajevo');
    apiAs($this->admin);
    $entry = makeEntry(EntryType::Page, $this->admin);

    putJson("/api/v1/cms/pages/{$entry->id}/publication", ['published_at' => '2030-01-01T12:00:00Z'])->assertOk()->assertJsonPath('data.status', 'scheduled');

    expect($entry->refresh()->published_at->utc()->format('H:i'))->toBe('12:00');
})->after(fn () => date_default_timezone_set('UTC'));

it('gives pages and posts addresses of their own', function () {
    $slugs = [
        makeEntry(EntryType::Page, $this->admin)->slug,
        makeEntry(EntryType::Page, $this->admin)->slug,
        makeEntry(EntryType::Post, $this->admin)->slug,
        makeEntry(EntryType::Post, $this->admin, ['title' => '???'])->slug,
    ];

    expect($slugs)->toBe(['about-us', 'about-us-2', 'about-us', 'post']);
});

it('keeps the address when the title changes or the address is left out', function () {
    $entry = makeEntry(EntryType::Page, $this->admin);
    apiAs($this->admin);

    putJson("/api/v1/cms/pages/{$entry->id}", ['title' => 'New name'])->assertOk()->assertJsonPath('data.slug', 'about-us')->assertJsonPath('data.body', null);
    putJson("/api/v1/cms/pages/{$entry->id}", ['title' => 'New name', 'slug' => 'Not Valid'])->assertJsonValidationErrorFor('slug');
});

it('keeps earlier texts and brings them back', function () {
    $entry = makeEntry(EntryType::Page, $this->admin);
    apiAs($this->admin);
    $url = "/api/v1/cms/pages/{$entry->id}";

    putJson($url, ['title' => 'About us', 'body' => 'Second', 'menu_position' => 3])->assertOk();
    putJson($url, ['title' => 'About us', 'body' => 'Second', 'menu_position' => 4])->assertOk();
    $revision = getJson("{$url}/revisions")->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.replaced_by.id', $this->admin->id)->json('data.0.id');

    postJson("{$url}/revisions/{$revision}/restore")->assertOk()->assertJsonPath('data.body', 'Hello')->assertJsonPath('data.menu_position', 4);
    expect($entry->revisions()->pluck('body')->all())->toBe(['Second', 'Hello']);

    $other = makeEntry(EntryType::Page, $this->admin, ['title' => 'Other']);
    postJson("/api/v1/cms/pages/{$other->id}/revisions/{$revision}/restore")->assertNotFound();
});

it('keeps only the last texts', function () {
    $entry = makeEntry(EntryType::Page, $this->admin);

    foreach (range(1, EntryService::MAX_REVISIONS + 3) as $number) {
        app(EntryService::class)->update($entry, ['title' => 'About us', 'body' => "Text {$number}"], $this->admin);
    }

    expect($entry->revisions()->count())->toBe(EntryService::MAX_REVISIONS)
        ->and($entry->revisions()->first()->body)->toBe('Text '.(EntryService::MAX_REVISIONS + 2));
});

it('lets only people who may publish change what visitors read', function () {
    $draft = makeEntry(EntryType::Page, $this->admin);
    $published = makeEntry(EntryType::Page, $this->admin, publishedAt: '-1 day');
    $scheduled = makeEntry(EntryType::Page, $this->admin, publishedAt: '+1 day');
    app(EntryService::class)->update($published, ['title' => 'About us', 'body' => 'Newer'], $this->admin);
    apiAs(permittedUser('cms.view', 'cms.edit'));

    putJson("/api/v1/cms/pages/{$draft->id}", ['title' => 'X'])->assertOk();
    putJson("/api/v1/cms/pages/{$published->id}", ['title' => 'X'])->assertForbidden();
    putJson("/api/v1/cms/pages/{$scheduled->id}", ['title' => 'X'])->assertForbidden();
    postJson("/api/v1/cms/pages/{$published->id}/revisions/{$published->revisions()->sole()->id}/restore")->assertForbidden();
    putJson("/api/v1/cms/pages/{$draft->id}/publication")->assertForbidden();
    deleteJson("/api/v1/cms/pages/{$published->id}/publication")->assertForbidden();
    deleteJson("/api/v1/cms/pages/{$draft->id}")->assertForbidden();

    apiAs(permittedUser('cms.edit', 'cms.publish', 'cms.delete'));
    getJson('/api/v1/cms/pages')->assertForbidden();
});

it('does not mix pages with posts', function () {
    $page = makeEntry(EntryType::Page, $this->admin, publishedAt: '-1 day');
    apiAs($this->admin);

    getJson("/api/v1/cms/posts/{$page->id}")->assertNotFound();
    getJson('/api/v1/cms/posts')->assertJsonCount(0, 'data');
    getJson('/api/v1/cms/public/posts/about-us')->assertNotFound();
    deleteJson("/api/v1/cms/pages/{$page->id}")->assertNoContent();
    expect(Entry::query()->count())->toBe(0);
});

it('filters and searches entries', function () {
    makeEntry(EntryType::Post, $this->admin, ['title' => 'Draft one']);
    makeEntry(EntryType::Post, $this->admin, ['title' => 'Live one', 'body' => 'Kiwi'], '-1 day');
    makeEntry(EntryType::Post, $this->admin, ['title' => 'Later one'], '+1 day');
    apiAs($this->admin);

    foreach (['status=draft' => 'Draft one', 'status=published' => 'Live one', 'status=scheduled' => 'Later one', 'search=kiwi' => 'Live one'] as $query => $title) {
        getJson("/api/v1/cms/posts?{$query}")->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', $title);
    }
    getJson('/api/v1/cms/posts?status=x')->assertJsonValidationErrorFor('status');
});
