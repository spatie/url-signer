<?php

use Spatie\UrlSigner\Support\Url;

it('can get the query parameters of a URL', function (string $url, array $expectedParameters) {
    $actualParameters = Url::queryParameters($url);

    expect($expectedParameters)->toBe($actualParameters);
})->with([
    ['spatie.be?a=1&b=2', ['a' => '1', 'b' => '2']],
    // ['spatie.be', []],
]);

it('can add query parameters to a URL', function (string $url, array $add, string $expectedUrl) {
    $actualUrl = Url::addQueryParameters($url, $add);

    expect($expectedUrl)->toBe($actualUrl);
})->with([
    ['spatie.be', ['a' => 1, 'b' => 2], 'spatie.be?a=1&b=2'],
]);

it('ignores the fragment when reading query parameters', function () {
    expect(Url::queryParameters('spatie.be?a=1&b=2#top'))->toBe(['a' => '1', 'b' => '2']);
});

it('keeps the fragment after the query when adding query parameters', function () {
    expect(Url::addQueryParameters('spatie.be?a=1#top', ['b' => 2]))->toBe('spatie.be?a=1&b=2#top');
    expect(Url::addQueryParameters('spatie.be#top', ['b' => 2]))->toBe('spatie.be?b=2#top');
});

it('keeps the fragment when removing query parameters', function () {
    expect(Url::withoutParameters('spatie.be?a=1&b=2#top', ['b']))->toBe('spatie.be?a=1#top');
    expect(Url::withoutParameters('spatie.be?b=2#top', ['b']))->toBe('spatie.be#top');
});
