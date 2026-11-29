<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\HtmlString;
use TallStackUi\Facades\TallStackUi;

/**
 * TallStackUI prints its script tags with root-absolute paths ("/tallstackui/..."),
 * which break when the app is served from a subfolder (e.g. /amigosecreto on DirectAdmin).
 * This rewrites them to the application's base URL.
 */
final class TallStackUiAssets
{
    public static function tags(?string $baseUrl = null): HtmlString
    {
        $base = rtrim($baseUrl ?? url('/'), '/');

        return new HtmlString(str_replace(
            ['src="/tallstackui/', 'href="/tallstackui/'],
            ['src="'.$base.'/tallstackui/', 'href="'.$base.'/tallstackui/'],
            TallStackUi::directives()->script(),
        ));
    }
}
