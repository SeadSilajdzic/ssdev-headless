<?php

namespace Ssdev\Headless\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\JsonResponse;
use Ssdev\Headless\Http\Requests\StartSetupRequest;
use Ssdev\Headless\Setup\SetupLauncher;
use Ssdev\Headless\Setup\SetupPage;
use Symfony\Component\HttpFoundation\Response;

final class SetupController
{
    private const ASSETS = __DIR__.'/../../../resources/setup';

    public function __construct(private SetupPage $page) {}

    public function show(Filesystem $files): View
    {
        return view('headless::setup', [
            'setup' => $this->page->data(),
            // Printed into the page: a project that is not set up yet has no build to serve them from.
            'styles' => $files->get(self::ASSETS.'/setup.css'),
            'script' => $files->get(self::ASSETS.'/setup.js'),
        ]);
    }

    public function store(StartSetupRequest $request, SetupLauncher $launcher): JsonResponse
    {
        $started = $launcher->launch($request->features(), $request->boolean('replace_files'));

        return new JsonResponse($this->page->progress(), $started ? Response::HTTP_ACCEPTED : Response::HTTP_CONFLICT);
    }

    public function progress(): JsonResponse
    {
        return new JsonResponse($this->page->progress());
    }
}
