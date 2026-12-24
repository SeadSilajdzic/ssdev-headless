<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Set up · Laravel Headless</title>
    <style>{!! $styles !!}</style>
</head>
<body>
    <div id="setup"><noscript>This page needs JavaScript. You can also run php artisan headless:install --features=… in the project.</noscript></div>
    <script id="setup-data" type="application/json">{!! json_encode($setup, JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR) !!}</script>
    <script>{!! $script !!}</script>
</body>
</html>
