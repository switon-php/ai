<?php

declare(strict_types=1);

namespace Switon\Ai;

/**
 * Ask the host to remove the latest settled turn from working history. The id guards against stale requests.
 *
 * Agency rejects a missing or mismatched last turn. A matching open turn stays in place.
 * Discarding a settled turn preserves the transcript and recorded usage.
 */
class DiscardTurnLetter implements Letter
{
    public function __construct(public string $turnId)
    {
    }

    public static function of(string $turnId): static
    {
        return new static($turnId);
    }
}
