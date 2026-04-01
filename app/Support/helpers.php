<?php

use App\Services\ScriptDisplayService;

if (! function_exists('display_text')) {
    function display_text(?string $value, ?string $locale = null): string
    {
        return app(ScriptDisplayService::class)->display($value, $locale);
    }
}