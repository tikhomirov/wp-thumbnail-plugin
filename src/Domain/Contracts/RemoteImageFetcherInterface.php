<?php

namespace KamaThumb\Domain\Contracts;

interface RemoteImageFetcherInterface
{
    public function download(string $url): ?string;
}
