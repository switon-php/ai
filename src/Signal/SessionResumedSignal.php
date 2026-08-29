<?php

declare(strict_types=1);

namespace Switon\Ai\Signal;

/**
 * Closes a running turn left behind by a previous process.
 *
 * {@see \Switon\Agency\Agent::start()} preserves a suspended turn and its pending interrupt.
 */
class SessionResumedSignal extends AssistantSignal
{
    public const string NAME = 'session_resumed';

    public function __construct(
        string $body = 'Session restarted. This unfinished turn was closed.',
    ) {
        parent::__construct(self::NAME, body: $body);
    }
}
