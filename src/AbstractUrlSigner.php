<?php

namespace Spatie\UrlSigner;

use DateTime;
use DateTimeInterface;
use Spatie\UrlSigner\Contracts\UrlSigner as UrlSignerContract;
use Spatie\UrlSigner\Exceptions\InvalidExpiration;
use Spatie\UrlSigner\Exceptions\InvalidSignatureKey;
use Spatie\UrlSigner\Support\Str;
use Spatie\UrlSigner\Support\Url;

abstract class AbstractUrlSigner implements UrlSignerContract
{
    public function __construct(
        protected string $defaultSignatureKey,
        protected string $expiresParameterName = 'expires',
        protected string $signatureParameterName = 'signature'
    ) {
        if ($this->defaultSignatureKey == '') {
            throw InvalidSignatureKey::signatureEmpty();
        }
    }

    abstract protected function createSignature(
        string $url,
        string $expiration,
        string $signatureKey,
    ): string;

    public function sign(
        string $url,
        int|DateTimeInterface $expiration,
        ?string $signatureKey = null,
    ): string {
        $signatureKey ??= $this->defaultSignatureKey;

        $expiration = $this->getExpirationTimestamp($expiration);

        [$url, $fragment] = array_pad(explode('#', $url, 2), 2, null);

        $normalizedUrl = $this->getIntendedUrl($url);

        $signature = $this->createSignature($normalizedUrl, $expiration, $signatureKey);

        return $this->signUrl($normalizedUrl, $expiration, $signature).($fragment !== null ? "#{$fragment}" : '');
    }

    protected function signUrl(string $url, string $expiration, $signature): string
    {
        return Url::addQueryParameters($url, [
            $this->expiresParameterName => $expiration,
            $this->signatureParameterName => $signature,
        ]);
    }

    public function validate(string $url, ?string $signatureKey = null): bool
    {
        $signatureKey ??= $this->defaultSignatureKey;

        if (str_contains($url, '#')) {
            if ($this->validate(Str::before($url, '#'), $signatureKey)) {
                return true;
            }
        }

        // Keep validating URLs whose fragments were included in signatures by older versions.
        $queryParameters = Url::queryParameters($url);
        if ($this->isMissingAQueryParameter($queryParameters)) {
            return false;
        }

        if (Url::hasAmbiguousQueryParameters($url)) {
            return false;
        }

        $expiration = $queryParameters[$this->expiresParameterName];
        $providedSignature = $queryParameters[$this->signatureParameterName];

        if (! is_string($expiration)) {
            return false;
        }

        if (! is_string($providedSignature)) {
            return false;
        }

        $timestamp = filter_var($expiration, FILTER_VALIDATE_INT);

        if ($timestamp === false) {
            return false;
        }

        if (! $this->isFuture($timestamp)) {
            return false;
        }

        if (! $this->hasValidSignature($url, $signatureKey)) {
            return false;
        }

        return true;
    }

    protected function isMissingAQueryParameter(array $query): bool
    {
        if (! isset($query[$this->expiresParameterName])) {
            return true;
        }

        if (! isset($query[$this->signatureParameterName])) {
            return true;
        }

        return false;
    }

    protected function isFuture(int $timestamp): bool
    {
        return $timestamp >= (new DateTime)->getTimestamp();
    }

    protected function getIntendedUrl(string $url): string
    {
        return Url::withoutParameters($url, [
            $this->expiresParameterName,
            $this->signatureParameterName,
        ]);
    }

    protected function getExpirationTimestamp(DateTimeInterface|int $expirationInSeconds): string
    {
        if (is_int($expirationInSeconds)) {
            $expirationInSeconds = (new DateTime)->modify($expirationInSeconds.' seconds');
        }

        if (! $expirationInSeconds instanceof DateTimeInterface) {
            throw InvalidExpiration::wrongType();
        }

        if (! $this->isFuture($expirationInSeconds->getTimestamp())) {
            throw InvalidExpiration::isInPast();
        }

        return (string) $expirationInSeconds->getTimestamp();
    }

    protected function hasValidSignature(
        string $url,
        string $signatureKey,
    ): bool {
        $queryParameters = Url::queryParameters($url);

        $expiration = $queryParameters[$this->expiresParameterName];
        $providedSignature = $queryParameters[$this->signatureParameterName];

        $intendedUrl = $this->getIntendedUrl($url);

        $validSignature = $this->createSignature($intendedUrl, $expiration, $signatureKey);

        return hash_equals($validSignature, $providedSignature);
    }
}
