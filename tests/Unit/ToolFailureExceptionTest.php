<?php

declare(strict_types=1);

namespace Switon\Ai\Tests\Unit;

use Error;
use PHPUnit\Framework\Attributes\CoversClass;
use Switon\Ai\Exception\InvalidToolArgumentsException;
use Switon\Ai\Exception\ToolDeniedException;
use Switon\Ai\Tests\TestCase;
use Switon\Ai\ToolCall;

#[CoversClass(ToolDeniedException::class)]
#[CoversClass(InvalidToolArgumentsException::class)]
class ToolFailureExceptionTest extends TestCase
{
    public function testToolFailuresKeepAThrowableCause(): void
    {
        $cause = new Error('provider down');

        $denied = new ToolDeniedException(previous: $cause);
        $invalid = new InvalidToolArgumentsException('bad json', new ToolCall(), previous: $cause);

        $this->assertSame($cause, $denied->getPrevious());
        $this->assertSame($cause, $invalid->getPrevious());
    }
}
