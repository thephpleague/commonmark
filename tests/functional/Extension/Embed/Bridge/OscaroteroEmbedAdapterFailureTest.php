<?php

declare(strict_types=1);

/*
 * This file is part of the league/commonmark package.
 *
 * (c) Colin O'Dell <colinodell@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace League\CommonMark\Tests\Functional\Extension\Embed\Bridge;

use Embed\Embed as EmbedLib;
use Embed\Extractor;
use Embed\ExtractorFactory;
use Embed\Http\Crawler;
use Embed\Http\FactoryDiscovery;
use Embed\Http\NetworkException;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\Embed\Bridge\OscaroteroEmbedAdapter;
use League\CommonMark\Extension\Embed\Embed;
use League\CommonMark\Extension\Embed\EmbedExtension;
use League\CommonMark\MarkdownConverter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\UriInterface;

final class OscaroteroEmbedAdapterFailureTest extends TestCase
{
    // IP addresses, because embed/embed looks up host names even when the HTTP client is replaced
    private const GOOD_URL          = 'https://1.1.1.1/video';
    private const BROKEN_URL        = 'https://1.1.1.1/broken';
    private const BROKEN_OEMBED_URL = 'https://1.1.1.1/broken-oembed';
    private const MALFORMED_URL     = 'https://1.1.1.1:99999/';
    private const PHP_ERROR_URL     = 'https://1.1.1.1/php-error';
    private const SLOW_URL          = 'https://1.1.1.1/slow-video';
    private const SLOW_BROKEN_URL   = 'https://1.1.1.1/slow-broken';

    private const GOOD_HTML = '<iframe src="https://1.1.1.1/player"';

    /** @var list<array{\Throwable, string[]}> */
    private array $errors = [];

    /** @var list<string> */
    private array $requests = [];

    private ?\Closure $onRequest = null;

    public function testGoodUrlIsEmbedded(): void
    {
        $this->assertStringContainsString(self::GOOD_HTML, $this->convert(self::GOOD_URL));
    }

    /**
     * @dataProvider provideFailingUrls
     */
    #[DataProvider('provideFailingUrls')]
    public function testFailureUsesTheLinkFallback(string $url): void
    {
        $this->assertSame(
            \sprintf("<p>before</p>\n<p><a href=\"%1\$s\">%1\$s</a></p>\n<p>after</p>\n", $url),
            $this->convert("before\n\n" . $url . "\n\nafter")
        );
    }

    /**
     * @dataProvider provideFailingUrls
     */
    #[DataProvider('provideFailingUrls')]
    public function testFailureUsesTheRemoveFallback(string $url): void
    {
        $this->assertSame(
            "<p>before</p>\n<p>after</p>\n",
            $this->convert("before\n\n" . $url . "\n\nafter", 'remove')
        );
    }

    /**
     * @return iterable<array{string}>
     */
    public static function provideFailingUrls(): iterable
    {
        yield 'request fails' => [self::BROKEN_URL];
        yield 'oEmbed request fails' => [self::BROKEN_OEMBED_URL];
        yield 'malformed URL' => [self::MALFORMED_URL];
        yield 'PHP error' => [self::PHP_ERROR_URL];
    }

    /**
     * @dataProvider provideFailingUrls
     */
    #[DataProvider('provideFailingUrls')]
    public function testOtherUrlsAreStillEmbeddedAfterAFailure(string $url): void
    {
        $html = $this->convert(self::GOOD_URL . "\n\n" . $url . "\n\n" . self::GOOD_URL);

        $this->assertSame(2, \substr_count($html, self::GOOD_HTML));
        $this->assertStringContainsString('<a href="' . $url . '">', $html);
        $this->assertCount(1, $this->errors);
        $this->assertSame([$url], $this->errors[0][1]);
    }

    /**
     * @dataProvider provideRetrySecondsShorterThanTheSlowUrl
     */
    #[DataProvider('provideRetrySecondsShorterThanTheSlowUrl')]
    public function testUrlsAreNotFetchedOneByOneAfterTheTimeLimit(float $retrySeconds): void
    {
        $html = $this->convert(self::GOOD_URL . "\n\n" . self::SLOW_BROKEN_URL, 'link', null, $retrySeconds);

        $this->assertStringNotContainsString('<iframe', $html);
        $this->assertSame(['/video', '/slow-broken'], $this->requests);
        $this->assertCount(1, $this->errors);
        $this->assertInstanceOf(NetworkException::class, $this->errors[0][0]);
        $this->assertSame([self::GOOD_URL, self::SLOW_BROKEN_URL], $this->errors[0][1]);
    }

    /**
     * @return iterable<array{float}>
     */
    public static function provideRetrySecondsShorterThanTheSlowUrl(): iterable
    {
        yield 'disabled' => [0.0];
        yield 'too short' => [0.01];
    }

    public function testRemainingUrlsAreReportedWhenTheTimeLimitIsReachedPartWay(): void
    {
        $this->convert(\implode("\n\n", [self::SLOW_URL, self::MALFORMED_URL, self::GOOD_URL]), 'link', null, 0.4);

        // The malformed URL makes the first attempt fail before any request is sent
        $this->assertSame(['/slow-video'], $this->requests);
        $this->assertCount(1, $this->errors);
        $this->assertSame([self::MALFORMED_URL, self::GOOD_URL], $this->errors[0][1]);
    }

    public function testFailedBatchIsFreedBeforeFetchingOneByOne(): void
    {
        $factory = new class extends ExtractorFactory {
            /** @var list<\WeakReference<Extractor>> */
            public array $extractors = [];

            public function createExtractor(UriInterface $uri, RequestInterface $request, ResponseInterface $response, Crawler $crawler): Extractor
            {
                $extractor          = parent::createExtractor($uri, $request, $response, $crawler);
                $this->extractors[] = \WeakReference::create($extractor);

                return $extractor;
            }
        };

        $alive           = [];
        $this->onRequest = static function () use ($factory, &$alive): void {
            $alive[] = \count(\array_filter($factory->extractors, static fn (\WeakReference $extractor): bool => $extractor->get() !== null));
        };

        $this->convert(\implode("\n\n", [self::GOOD_URL, self::GOOD_URL, self::GOOD_URL, self::BROKEN_OEMBED_URL]), 'link', $factory);

        // The four pages are requested first, then the oEmbed endpoint of the last one fails
        $this->assertSame(['/video', '/video', '/video', '/broken-oembed', '/broken', '/video'], \array_slice($this->requests, 0, 6));
        $this->assertSame(4, $alive[4]);
        // The error's stack trace may still refer to the page that failed
        $this->assertLessThanOrEqual(1, $alive[5]);
    }

    public function testDefaultTimeLimitAllowsForSlowPages(): void
    {
        $adapter = new OscaroteroEmbedAdapter($this->createEmbedLib());
        $adapter->updateEmbeds([new Embed(self::MALFORMED_URL), $slow = new Embed(self::SLOW_URL), $good = new Embed(self::GOOD_URL)]);

        $this->assertNotNull($slow->getEmbedCode());
        $this->assertNotNull($good->getEmbedCode());
    }

    public function testALoneUrlIsNotFetchedAgain(): void
    {
        $this->convert(self::BROKEN_URL);

        $this->assertSame(['/broken'], $this->requests);
        $this->assertCount(1, $this->errors);
        $this->assertSame([self::BROKEN_URL], $this->errors[0][1]);
    }

    public function testNoErrorsAreReportedOnSuccess(): void
    {
        $this->convert(self::GOOD_URL . "\n\n" . self::GOOD_URL);

        $this->assertSame(['/video', '/video'], $this->requests);
        $this->assertSame([], $this->errors);
    }

    public function testCallbackMayThrow(): void
    {
        $this->expectException(NetworkException::class);

        $adapter = new OscaroteroEmbedAdapter($this->createEmbedLib(), static function (\Throwable $error): void {
            throw $error;
        });
        $adapter->updateEmbeds([new Embed(self::BROKEN_URL), new Embed(self::GOOD_URL)]);
    }

    public function testCallbackIsOptional(): void
    {
        (new OscaroteroEmbedAdapter($this->createEmbedLib()))->updateEmbeds([$broken = new Embed(self::BROKEN_URL), $good = new Embed(self::GOOD_URL)]);

        $this->assertNull($broken->getEmbedCode());
        $this->assertNotNull($good->getEmbedCode());
    }

    public function testFailureWhileExtractingTheCodeOnlyAffectsThatEmbed(): void
    {
        $factory = new ExtractorFactory();
        $factory->addDetector('code', FailingCodeDetector::class);

        $html = $this->convert(self::GOOD_URL . '?fail' . "\n\n" . self::GOOD_URL, 'link', $factory);

        $this->assertStringContainsString('<a href="' . self::GOOD_URL . '?fail">', $html);
        $this->assertStringContainsString(self::GOOD_HTML, $html);
    }

    private function convert(string $markdown, string $fallback = 'link', ?ExtractorFactory $extractorFactory = null, float $retrySeconds = 5.0): string
    {
        $onError = function (\Throwable $error, array $embeds): void {
            $this->errors[] = [$error, \array_map(static fn (Embed $embed): string => $embed->getUrl(), $embeds)];
        };

        $environment = new Environment([
            'embed' => [
                'adapter' => new OscaroteroEmbedAdapter($this->createEmbedLib($extractorFactory), $onError, $retrySeconds),
                'fallback' => $fallback,
            ],
        ]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new EmbedExtension());

        return (string) (new MarkdownConverter($environment))->convert($markdown);
    }

    private function createEmbedLib(?ExtractorFactory $extractorFactory = null): EmbedLib
    {
        $client = $this->createStub(ClientInterface::class);
        $client->method('sendRequest')->willReturnCallback(function (RequestInterface $request): ResponseInterface {
            $path             = $request->getUri()->getPath();
            $this->requests[] = $path;

            if ($this->onRequest !== null) {
                ($this->onRequest)();
            }

            if (\strpos($path, '/slow') === 0) {
                \usleep(500000);
            }

            switch ($path) {
                case '/video':
                case '/slow-video':
                    $head = '<meta property="og:video:url" content="https://1.1.1.1/player"><meta property="og:video:type" content="text/html">';
                    break;
                case '/broken-oembed':
                    $head = '<link rel="alternate" type="application/json+oembed" href="https://1.1.1.1/broken">';
                    break;
                case '/php-error':
                    throw new \TypeError('This may be caused by an unexpected response');
                default:
                    throw new NetworkException('Could not connect', 7, $request);
            }

            $response = FactoryDiscovery::getResponseFactory()->createResponse()->withHeader('Content-Type', 'text/html');
            $response->getBody()->write('<html><head><title>Test</title>' . $head . '</head><body></body></html>');
            $response->getBody()->rewind();

            return $response;
        });

        return new EmbedLib(new Crawler($client), $extractorFactory);
    }
}
