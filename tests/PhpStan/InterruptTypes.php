<?php

declare(strict_types=1);

namespace Switon\Ai\Tests\PhpStan;

use Psr\Container\ContainerInterface;
use Switon\Ai\AgentInterface;
use Switon\Ai\Suspension\RetryContinuation;
use Switon\Ai\Suspension\RetryInterrupt;
use Switon\Ai\Suspension\ToolReplyContinuation;
use Switon\Ai\Suspension\ToolReplyInterrupt;
use Switon\Ai\Suspension\ToolReviewContinuation;
use Switon\Ai\Suspension\ToolReviewInterrupt;
use Switon\Ai\Turn;

use function PHPStan\Testing\assertType;

function checkResumeTypes(AgentInterface $agent, Turn $turn, ContainerInterface $container): void
{
    $retry = new RetryInterrupt();
    $reply = new ToolReplyInterrupt('reply');
    $review = new ToolReviewInterrupt('review');
    $retry->resume($agent, $turn, RetryContinuation::of(), $container);
    $reply->resume($agent, $turn, ToolReplyContinuation::of('reply', 'ok'), $container);
    $review->resume($agent, $turn, ToolReviewContinuation::allow('review'), $container);

    // A valid call alone would also pass if resume() accepted every continuation.
    $start = 'Closure(' . AgentInterface::class . ', ' . Turn::class . ', ';
    $end = ', ' . ContainerInterface::class . '): void';
    assertType($start . RetryContinuation::class . $end, $retry->resume(...));
    assertType($start . ToolReplyContinuation::class . $end, $reply->resume(...));
    assertType($start . ToolReviewContinuation::class . $end, $review->resume(...));
}
