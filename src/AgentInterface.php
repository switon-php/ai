<?php

declare(strict_types=1);

namespace Switon\Ai;

use Switon\Ai\Suspension\Interrupt;
use Switon\Core\Attribute\AiEntry;
use Throwable;

/**
 * Host-facing contract for one agent in a delegation tree.
 *
 * A host can supply a profile directly or resolve one from the catalog.
 * A suspended turn resumes with a matching continuation.
 *
 * Road-signs:
 * - agent thread and first turn: `switon/agency/docs/README.md#quick-start`
 * - profile catalog and prompt assembly: ProfilesInterface / ChartersInterface
 * - synchronous delegation: AsToolToolkit / AsToolResult
 * - background task reports: TaskFinishSignal / TaskFinishPart
 * - tool review / external replies / retry: Interrupt / Continuation
 * - chat history / compaction: ThreadsInterface / ExcerptExtension (switon/thread)
 *
 * @see \Switon\Agency\Agent
 * @see \Switon\Agency\LoopInterface Agent runtime and tool calls (switon/agency)
 * @see \Switon\Agency\ProfilesInterface
 * @see \Switon\Agency\Thread\TaskFinishPart
 * @see \Switon\Ai\Suspension\Interrupt
 * @see \Switon\Ai\Suspension\Continuation
 * @see \Switon\Thread\ThreadsInterface
 * @see \Switon\Thread\ExcerptExtension
 */
#[AiEntry('agent')]
interface AgentInterface
{
    /** Full thread id (host UUID or `host.leaf`). */
    public function threadId(): string;

    /** Context history the agent reasons over. */
    public function thread(): Thread;

    /** Shared across deliveries until {@see Charter::invalidate()} or a change of profile ID. */
    public function charter(): Charter;

    /** Delegation depth (root = 0). */
    public function depth(): int;

    /** Delegating parent; null on root. */
    public function parent(): ?AgentInterface;

    /** Root of the delegation tree (self on root). */
    public function root(): AgentInterface;

    /** Tool sandbox. An empty value on a delegated agent uses the root's. */
    public function workspace(): string;

    public function profile(): Profile;

    /**
     * Supply a resolved profile. Agency ignores a matching ID, even with different settings.
     * Changing the ID clears the cached charter and saves the new profile ID in thread state.
     */
    public function switchProfile(Profile $profile): void;

    /** Spawn delegated worker; its inbox starts immediately. Optional leaf (`t10001`…), null allocates under `root()`. */
    public function spawn(Profile $profile, ?string $leaf = null): static;

    /**
     * Start the inbox once after creating or loading the agent. Agency preserves a suspended
     * turn for its continuation and closes a leftover running turn before accepting mail.
     */
    public function start(): void;

    /**
     * Submit after `start()`. Ordinary mail can wait for inbox space and returns on acceptance.
     * A background worker reporting to an active parent can wait until the next model input
     * or the end of the turn. A suspended parent still needs its continuation.
     *
     * @throws \Switon\Agency\Exception\DeliveryException The inbox could not accept the delivery in time.
     */
    public function deliver(Envelope $envelope): void;

    /**
     * Submit once after `start()` and wait for this delivery. Calling `deliver()` first would submit twice.
     * Inspect {@see Turn::$interrupt} before reading the last output. A model error can leave
     * a retry interrupt on the thread's last turn and propagate to the caller.
     * Returns null when no turn remains after {@see DiscardTurnLetter}.
     *
     * @throws \Switon\Agency\Exception\DeliveryException The inbox could not accept the delivery in time.
     * @throws \Switon\Sync\Exception\WaitCancelledException The waiting coroutine was cancelled. The worker can continue.
     * @throws Throwable Delivery failure or cancellation of the run.
     */
    public function run(Envelope $envelope): ?Turn;

    /** Abort in-flight run; blocks until worker quiescent. Inbox stays open. */
    public function cancel(): void;

    public function isCancelled(): bool;

    /** Receive one {@see StreamDelta} while this agent is streaming. */
    public function onDelta(StreamDelta $delta): void;

    /** This worker and every spawned child are blocked waiting for the next letter. */
    public function isIdle(): bool;

    /** Mark cancel, close the inbox, and fail queued sync runs. Does not wait for the in-flight tool. */
    public function shutdown(): void;
}
