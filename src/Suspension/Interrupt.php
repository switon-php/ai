<?php

declare(strict_types=1);

namespace Switon\Ai\Suspension;

use JsonSerializable;
use Psr\Container\ContainerInterface;
use Switon\Ai\AgentInterface;
use Switon\Ai\Turn;
use Switon\Ai\TurnStatus;
use Switon\Core\Attribute\AiEntry;

use function property_exists;

/**
 * Opaque suspend reason on a {@see Turn} — Turn only knows it was suspended.
 *
 * Resumable by nature: an interrupt waits for one paired {@see Continuation}, and only a
 * `suspended` turn carries one.
 *
 * Guidance: the host clears {@see Turn::$interrupt} and sets {@see TurnStatus::Running} before `resume()`. The caller persists the turn.
 *
 * @see \Switon\Ai\Suspension\Continuation
 */
#[AiEntry('interrupt', 'suspension', 'human-in-the-loop')]
abstract class Interrupt implements JsonSerializable
{
    /** Unix time (float seconds) the turn suspended; stamped by the caller that parks the turn. */
    public ?float $suspendedAt = null;

    /**
     * Apply a paired continuation after the host clears the interrupt and marks the turn running.
     * Validate call IDs before mutating results. On rejection Agency restores the interrupt and
     * suspended status, but other mutations to the turn remain.
     *
     * @param AgentInterface $agent Ambient context (conversation / charter / profile); built-ins ignore it.
     * @param Turn $turn The turn being resumed.
     * @param Continuation $mail Host-routed mail that pairs with this interrupt.
     * @param ContainerInterface $container Service access for subclasses (interrupts are `new`-constructed).
     */
    abstract public function resume(AgentInterface $agent, Turn $turn, Continuation $mail, ContainerInterface $container): void;

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return ['class' => static::class] + get_object_vars($this);
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function decode(array $data): static
    {
        $interrupt = new static();
        foreach ($data as $key => $value) {
            if (!property_exists($interrupt, $key)) {
                continue;
            }
            $interrupt->$key = $value;
        }

        return $interrupt;
    }
}
