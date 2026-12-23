<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Ssdev\Headless\Features\Cms\EntryService;
use Ssdev\Headless\Features\Cms\EntryType;
use Ssdev\Headless\Features\Cms\Media;

use function Pest\Laravel\deleteJson;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\putJson;

beforeEach(function () {
    Storage::fake('public');
    $this->admin = apiAs(cmsAdmin());
    $this->upload = fn (string $name = 'door.jpg'): int => postJson('/api/v1/cms/media', ['image' => UploadedFile::fake()->image($name), 'alt' => 'Door'])->assertCreated()->json('data.id');
});

it('uploads, describes, finds and deletes an image', function () {
    $id = ($this->upload)();
    $path = Media::query()->sole()->path;
    Storage::disk('public')->assertExists($path);

    putJson("/api/v1/cms/media/{$id}", ['alt' => 'Red door'])->assertOk()->assertJsonPath('data.alt', 'Red door');
    getJson('/api/v1/cms/media?search=red')->assertJsonCount(1, 'data');
    getJson('/api/v1/cms/media?search=blue')->assertJsonCount(0, 'data');
    deleteJson("/api/v1/cms/media/{$id}")->assertNoContent();
    Storage::disk('public')->assertMissing($path);
});

it('takes only real images within the limits', function (Closure $file) {
    postJson('/api/v1/cms/media', ['image' => $file()])->assertJsonValidationErrorFor('image');
    expect(Storage::disk('public')->allFiles())->toBe([]);
})->with([
    'script' => fn () => UploadedFile::fake()->createWithContent('a.jpg', '<?php echo 1;'),
    'svg' => fn () => UploadedFile::fake()->createWithContent('a.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script/></svg>'),
    'too large' => fn () => UploadedFile::fake()->image('a.jpg')->size(5000),
    'too wide' => fn () => UploadedFile::fake()->image('a.png', 6001, 1),
]);

it('keeps an image that a text uses', function (string $body) {
    $id = ($this->upload)();
    $entry = makeEntry(EntryType::Page, $this->admin, ['body' => str_replace('ID', (string) $id, $body)]);
    deleteJson("/api/v1/cms/media/{$id}")->assertJsonValidationErrorFor('media');

    app(EntryService::class)->delete($entry);
    deleteJson("/api/v1/cms/media/{$id}")->assertNoContent();
})->with(['![](media:ID)', '![x](media:ID "t")', '![x](<media:ID>)', "![x][a]\n\n[a]: media:ID"]);

it('keeps an image that is a cover', function () {
    $id = ($this->upload)();
    makeEntry(EntryType::Page, $this->admin, ['cover_id' => $id]);

    deleteJson("/api/v1/cms/media/{$id}")->assertJsonValidationErrorFor('media');
});

it('keeps an image of an earlier text, but not one with a similar number', function () {
    $id = ($this->upload)();
    $entry = makeEntry(EntryType::Page, $this->admin, ['body' => "![](media:{$id}0)"]);
    app(EntryService::class)->update($entry, ['title' => 'About us', 'body' => "![](media:{$id})"], $this->admin);
    app(EntryService::class)->update($entry, ['title' => 'About us', 'body' => 'Plain'], $this->admin);
    deleteJson("/api/v1/cms/media/{$id}")->assertJsonValidationErrorFor('media');

    $entry->revisions()->where('body', "![](media:{$id})")->delete();
    deleteJson("/api/v1/cms/media/{$id}")->assertNoContent();
});

it('needs permissions to upload and delete', function () {
    $id = ($this->upload)();
    apiAs(permittedUser('cms.view'));

    getJson('/api/v1/cms/media')->assertOk();
    postJson('/api/v1/cms/media', ['image' => UploadedFile::fake()->image('a.jpg')])->assertForbidden();
    putJson("/api/v1/cms/media/{$id}", ['alt' => 'x'])->assertForbidden();
    deleteJson("/api/v1/cms/media/{$id}")->assertForbidden();
});
