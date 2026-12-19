<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Tests\Support;

use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * MockHttpClient response factory that records the URL and the options of every request and answers 200 "ok".
 */
final class RequestRecorder
{
    /** @var list<array{method: string, url: string, options: array<string, mixed>}> */
    public array $calls = [];

    /**
     * @param array<string, mixed> $options
     */
    public function __invoke(string $method, string $url, array $options): MockResponse
    {
        $this->calls[] = ['method' => $method, 'url' => $url, 'options' => $options];

        return new MockResponse('ok', ['http_code' => 200]);
    }
}
