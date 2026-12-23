<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Ssdev\ApiContracts\Testing\InteractsWithApiContract;
use Ssdev\Headless\Features\Cms\EntryType;

use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\putJson;

uses(InteractsWithApiContract::class);

beforeEach(function () {
    Storage::fake('public');
    config(['api-contract.snapshot_dir' => packageSnapshotDirectory(), 'api-contract.strict' => true]);
    $this->admin = apiAs(cmsAdmin());
    $this->media = postJson('/api/v1/cms/media', ['image' => UploadedFile::fake()->image('a.jpg'), 'alt' => 'Door'])->assertCreated()->json('data.id');
    $this->fields = ['title' => 'About us', 'excerpt' => 'Short', 'body' => 'Hello', 'cover_id' => $this->media, 'menu_position' => 1];
});

it('staff cms endpoints match their contracts', function () {
    $created = postJson('/api/v1/cms/pages', $this->fields)->assertCreated()->json();
    $url = "/api/v1/cms/pages/{$created['data']['id']}";
    $this->assertMatchesApiContract('POST_api_v1_cms_pages', $created);
    putJson($url, [...$this->fields, 'body' => 'Newer'])->assertOk();

    $this->assertMatchesApiContract('PUT_api_v1_cms_pages_show_publication', putJson("{$url}/publication")->assertOk()->json());
    $this->assertMatchesApiContract('GET_api_v1_cms_pages', getJson('/api/v1/cms/pages')->assertOk()->json());
    $this->assertMatchesApiContract('GET_api_v1_cms_pages_show', getJson($url)->assertOk()->json());
    $this->assertMatchesApiContract('GET_api_v1_cms_pages_show_revisions', getJson("{$url}/revisions")->assertOk()->json());
    $this->assertMatchesApiContract('GET_api_v1_cms_media', getJson('/api/v1/cms/media')->assertOk()->json());
});

it('public cms endpoints match their contracts', function () {
    makeEntry(EntryType::Page, $this->admin, $this->fields, '-1 day');
    makeEntry(EntryType::Post, $this->admin, $this->fields, '-1 day');

    $this->assertMatchesApiContract('GET_api_v1_cms_public_menu', getJson('/api/v1/cms/public/menu')->assertOk()->json());
    $this->assertMatchesApiContract('GET_api_v1_cms_public_pages_show', getJson('/api/v1/cms/public/pages/about-us')->assertOk()->json());
    $this->assertMatchesApiContract('GET_api_v1_cms_public_posts', getJson('/api/v1/cms/public/posts')->assertOk()->json());
    $this->assertMatchesApiContract('GET_api_v1_cms_public_posts_show', getJson('/api/v1/cms/public/posts/about-us')->assertOk()->json());
});
