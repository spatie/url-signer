<?php

namespace Spatie\UrlSigner\Support;

class Url
{
    public static function queryParameters(string $url): array
    {
        $baseUrl = Str::after(self::withoutFragment($url), '?');

        parse_str($baseUrl, $queryParameters);

        return $queryParameters;
    }

    public static function addQueryParameters(string $url, array $newQueryParameters): string
    {
        $urlQueryParameters = self::queryParameters($url);

        $allQueryParameters = array_merge($urlQueryParameters, $newQueryParameters);

        $baseUrl = Str::before(self::withoutFragment($url), '?');

        return $baseUrl.'?'.http_build_query($allQueryParameters).self::fragment($url);
    }

    public static function withoutParameters(string $url, array $unwantedParameterNames = []): string
    {
        $urlQueryParameters = self::queryParameters($url);

        foreach ($unwantedParameterNames as $name) {
            if (array_key_exists($name, $urlQueryParameters)) {
                unset($urlQueryParameters[$name]);
            }
        }

        $baseUrl = Str::before(self::withoutFragment($url), '?');

        if (count($urlQueryParameters) === 0) {
            return $baseUrl.self::fragment($url);
        }

        return $baseUrl.'?'.http_build_query($urlQueryParameters).self::fragment($url);
    }

    public static function withoutFragment(string $url): string
    {
        return Str::before($url, '#');
    }

    /**
     * The fragment including its leading '#', or an empty string.
     */
    public static function fragment(string $url): string
    {
        return str_contains($url, '#') ? '#'.Str::after($url, '#') : '';
    }
}
