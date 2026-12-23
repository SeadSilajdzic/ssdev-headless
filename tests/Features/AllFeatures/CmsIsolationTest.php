<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Ssdev\Headless\Features\Cms\Entry;
use Ssdev\Headless\Features\Cms\EntryService;
use Ssdev\Headless\Features\Cms\EntryType;
use Ssdev\Headless\Features\Cms\MediaLibrary;
use Ssdev\Headless\Features\Tenancy\Tenant;
use Ssdev\Headless\Features\Tenancy\TenantDeletionService;
use Ssdev\Headless\Features\Tenancy\TenantOwnerPermissions;
use Ssdev\Headless\Permissions\PermissionSynchronizer;

use function Pest\Laravel\deleteJson;
use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

beforeEach(function () {
    Storage::fake('public');
    app(PermissionSynchronizer::class)->sync();
    $this->acme = makeTenant('acme');
    $this->globex = makeTenant('globex');
    $this->owner = tenantUser($this->acme);
    $this->acme->execute(fn () => app(TenantOwnerPermissions::class)->grant($this->owner));
});

function publishedPost(Tenant $tenant): Entry
{
    return $tenant->execute(function () use ($tenant): Entry {
        $author = tenantUser($tenant);
        $media = app(MediaLibrary::class)->add(UploadedFile::fake()->image('a.jpg'), null);
        $entry = makeEntry(EntryType::Post, $author, ['cover_id' => $media->id], '-1 day');

        return app(EntryService::class)->update($entry, ['title' => 'About us', 'body' => 'Newer', 'cover_id' => $media->id], $author);
    });
}

it('hides another tenant\'s site and refuses links to it', function () {
    $theirs = publishedPost($this->globex);
    apiAs($this->owner);
    $url = fn (string $path): string => tenantUrl($this->acme, "api/v1/cms/{$path}");

    foreach (['pages', 'posts', 'media', 'public/posts', 'public/menu'] as $list) {
        getJson($url($list))->assertOk()->assertJsonCount(0, 'data');
    }

    getJson($url("posts/{$theirs->id}"))->assertNotFound();
    getJson($url('public/posts/about-us'))->assertNotFound();
    deleteJson($url("media/{$theirs->cover_id}"))->assertNotFound();
    postJson($url('posts'), ['title' => 'X', 'cover_id' => $theirs->cover_id])->assertJsonValidationErrorFor('cover_id');

    $mine = postJson($url('posts'), ['title' => 'X', 'body' => "![](media:{$theirs->cover_id})"])->assertCreated()->json('data.id');
    $this->acme->execute(fn () => app(EntryService::class)->publish(Entry::query()->findOrFail($mine), now()));
    expect(getJson($url('public/posts/x'))->assertOk()->json('data.html'))->not->toContain('<img');
});

it('gives tenants the same addresses', function () {
    expect([publishedPost($this->acme)->slug, publishedPost($this->globex)->slug])->toBe(['about-us', 'about-us']);
    get(tenantUrl($this->acme, 'blog/about-us'))->assertOk();
    get(tenantUrl($this->globex, 'blog/about-us'))->assertOk();
});

it('deletes a tenant\'s site and images with the tenant and nobody else\'s', function () {
    publishedPost($this->acme);
    publishedPost($this->globex);

    app(TenantDeletionService::class)->delete(tenantsManager(), $this->acme);

    foreach (['cms_entries', 'cms_media', 'cms_revisions'] as $table) {
        expect(DB::table($table)->pluck('tenant_id')->unique()->all())->toBe([$this->globex->id]);
    }
    expect(Storage::disk('public')->allFiles())->toBe([DB::table('cms_media')->value('path')]);
});
