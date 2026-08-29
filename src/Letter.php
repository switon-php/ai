<?php

declare(strict_types=1);

namespace Switon\Ai;

/**
 * The payload of one {@see Envelope}.
 *
 * Agency routes these inputs:
 * - {@see Message\UserMessage} and {@see Signal\UserSignal} start turns. A background
 *   {@see \Switon\Agency\Thread\TaskFinishSignal} can join an active turn as a part.
 * - {@see Suspension\Continuation} resumes a suspended turn.
 * - {@see DiscardTurnLetter} asks the host to drop a turn from working history.
 * Assistant and tool messages belong to the loop's history. Sending them does not start a turn.
 */
interface Letter
{
}
