<?php

namespace KamaThumb\Infrastructure\WordPress;

use KamaThumb\Domain\Contracts\RemoteImageFetcherInterface;

final class WordPressRemoteImageFetcher implements RemoteImageFetcherInterface
{
    private const MAX_BYTES = 10485760;

    public function download(string $url): ?string
    {
        $parts = wp_parse_url($url);
        if (! is_array($parts) || ! in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true) || empty($parts['host'])) {
            return null;
        }

        $response = wp_safe_remote_get($url, [
            'timeout'             => 8,
            'redirection'         => 3,
            'limit_response_size' => self::MAX_BYTES,
            'headers'             => ['Accept' => 'image/*'],
        ]);

        if (is_wp_error($response) || (int) wp_remote_retrieve_response_code($response) !== 200) {
            return null;
        }

        $body = wp_remote_retrieve_body($response);
        if (! is_string($body) || $body === '' || strlen($body) >= self::MAX_BYTES) {
            return null;
        }

        $temporaryPath = wp_tempnam($url);
        if (! is_string($temporaryPath) || $temporaryPath === '') {
            return null;
        }

        if (file_put_contents($temporaryPath, $body) === false) {
            @unlink($temporaryPath);

            return null;
        }

        $image = @getimagesize($temporaryPath);
        $allowedTypes = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF];
        if (defined('IMAGETYPE_WEBP')) {
            $allowedTypes[] = IMAGETYPE_WEBP;
        }
        if (defined('IMAGETYPE_AVIF')) {
            $allowedTypes[] = IMAGETYPE_AVIF;
        }

        if (! is_array($image) || ! in_array($image[2] ?? null, $allowedTypes, true)) {
            @unlink($temporaryPath);

            return null;
        }

        return $temporaryPath;
    }
}
