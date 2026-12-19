<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Tests\Support;

use Symfony\Component\HttpClient\Response\MockResponse;

use function str_ends_with;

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

        if (str_ends_with($url, '/redirect-to-metadata')) {
            return new MockResponse('', ['http_code' => 302, 'response_headers' => ['Location: http://169.254.169.254/latest/meta-data/'], 'primary_ip' => '93.184.216.34']);
        }

        return new MockResponse('ok', ['http_code' => 200]);
    }
}
