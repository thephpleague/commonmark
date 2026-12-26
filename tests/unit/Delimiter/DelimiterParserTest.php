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

namespace League\CommonMark\Tests\Unit\Delimiter;

use League\CommonMark\Delimiter\Processor\DelimiterProcessorInterface;
use League\CommonMark\Delimiter\Processor\TransparentDelimiterProcessorInterface;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\MarkdownConverter;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

final class DelimiterParserTest extends TestCase
{
    public function testLooksPastTransparentDelimiters(): void
    {
        $processors = [$this->createTransparentProcessor('=', 1)];

        $this->assertSame('<p>a<strong>==b==</strong>c</p>', $this->convert('a**==b==**c', $processors));
        $this->assertSame('<p>a<em>=b=</em>c</p>', $this->convert('a*=b=*c', $processors));
    }

    public function testStopsAtOtherDelimiters(): void
    {
        $this->assertSame('<p>a**==b==**c</p>', $this->convert('a**==b==**c', [$this->createProcessor('=', 1)]));
        $this->assertSame('<p>a**==b==**c</p>', $this->convert('a**==b==**c', []));
    }

    public function testLooksPastSeveralTransparentRuns(): void
    {
        $processors = [$this->createTransparentProcessor('=', 1), $this->createTransparentProcessor('+', 1)];

        $this->assertSame('<p>a<strong>=++b++=</strong>c</p>', $this->convert('a**=++b++=**c', $processors));
        $this->assertSame('<p>a**=++(b)++=**c</p>', $this->convert('a**=++(b)++=**c', $processors));
        $this->assertSame('<p>a**=++b++=**c</p>', $this->convert('a**=++b++=**c', [$processors[0], $this->createProcessor('+', 1)]));
    }

    public function testRunShorterThanMinimumLengthIsNotTransparent(): void
    {
        $processors = [$this->createTransparentProcessor('=', 2)];

        $this->assertSame('<p>a**=b=**c</p>', $this->convert('a**=b=**c', $processors));
        $this->assertSame('<p>a<strong>==b==</strong>c</p>', $this->convert('a**==b==**c', $processors));
    }

    public function testRunLengthDecidesWhichProcessorIsAsked(): void
    {
        $processors = [$this->createProcessor('=', 1), $this->createTransparentProcessor('=', 2)];

        $this->assertSame('<p>a**=b=**c</p>', $this->convert('a**=b=**c', $processors));
        $this->assertSame('<p>a<strong>==b==</strong>c</p>', $this->convert('a**==b==**c', $processors));

        $processors = [$this->createTransparentProcessor('=', 2), $this->createProcessor('=', 3)];

        $this->assertSame('<p>a**=b=**c</p>', $this->convert('a**=b=**c', $processors));
        $this->assertSame('<p>a<strong>==b==</strong>c</p>', $this->convert('a**==b==**c', $processors));
        $this->assertSame('<p>a**===b===**c</p>', $this->convert('a**===b===**c', $processors));
    }

    public function testMinimumLengthIsNotNeededBeforeTheConfigurationIsAvailable(): void
    {
        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());

        $isRegistered = false;
        $processor    = $this->createStub(TransparentDelimiterProcessorInterface::class);
        $processor->method('getOpeningCharacter')->willReturn('=');
        $processor->method('getClosingCharacter')->willReturn('=');
        $processor->method('getMinLength')->willReturnCallback(static function () use (&$isRegistered): int {
            self::assertTrue($isRegistered, 'The configuration is only injected after the processor is added');

            return 1;
        });

        $environment->addDelimiterProcessor($processor);
        $isRegistered = true;

        $this->assertSame('<p>a<em>=b</em>c</p>', \rtrim((string) (new MarkdownConverter($environment))->convert('a*=b*c')));
    }

    /**
     * @param DelimiterProcessorInterface[] $processors
     */
    private function convert(string $markdown, array $processors): string
    {
        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        foreach ($processors as $processor) {
            $environment->addDelimiterProcessor($processor);
        }

        return \rtrim((string) (new MarkdownConverter($environment))->convert($markdown));
    }

    private function createProcessor(string $character, int $minLength): DelimiterProcessorInterface
    {
        return $this->configure($this->createStub(DelimiterProcessorInterface::class), $character, $minLength);
    }

    private function createTransparentProcessor(string $character, int $minLength): DelimiterProcessorInterface
    {
        return $this->configure($this->createStub(TransparentDelimiterProcessorInterface::class), $character, $minLength);
    }

    /**
     * Sets up a processor that never matches, so its delimiters stay in the output
     *
     * @param DelimiterProcessorInterface&Stub $processor
     */
    private function configure(DelimiterProcessorInterface $processor, string $character, int $minLength): DelimiterProcessorInterface
    {
        $processor->method('getOpeningCharacter')->willReturn($character);
        $processor->method('getClosingCharacter')->willReturn($character);
        $processor->method('getMinLength')->willReturn($minLength);
        $processor->method('getDelimiterUse')->willReturn(0);

        return $processor;
    }
}
