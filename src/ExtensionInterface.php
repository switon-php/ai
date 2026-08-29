<?php

declare(strict_types=1);

namespace Switon\Ai;

/**
 * Agent lifecycle extension point from inbound letter through turn, model step, and tool call.
 *
 * Guidance: mutate the supplied object; `reviewTool()` alone answers whether the call needs review.
 *
 * Extend {@see AbstractExtension}; {@see \Switon\Agency\ExtensionsInterface} fans registrations
 * into one implementation.
 */
interface ExtensionInterface
{
    /** Before routing a letter. A continuation may refer to an existing suspended turn. */
    public function inbound(AgentInterface $agent, Envelope $envelope): void;

    /**
     * The new turn already contains its first input. Inspect it through `$turn`.
     * The agent's thread still contains only prior history, so folding here excludes the new turn.
     */
    public function beforeTurn(AgentInterface $agent, Turn $turn): void;

    /** A delivery finished. The turn may still be suspended and resume in another delivery. */
    public function afterTurn(AgentInterface $agent, Turn $turn): void;

    /**
     * Adjust the prompt or tools for the pending step. Its input is already on the thread.
     * Agency takes effort from the envelope after this hook and may retry the step internally.
     */
    public function beforeModel(AgentInterface $agent, Charter $charter): void;

    /** Before the response's tools run. Internal retries skip this hook for discarded responses. */
    public function afterModel(AgentInterface $agent, Completion $completion): void;

    /**
     * Before one tool call that is about to run — side effects only (audit, rewrite `$call->arguments`).
     *
     * {@see reviewTool()} is asked first. A call that suspends for approval does not reach here.
     */
    public function beforeTool(AgentInterface $agent, ToolCall $call): void;

    /**
     * Whether this call needs host review before it runs — `true` suspends on
     * {@see Suspension\ToolReviewInterrupt}, `false` runs straight through.
     *
     * Not asked again once the host approves that call.
     */
    public function reviewTool(AgentInterface $agent, ToolCall $call): bool;

    /**
     * After one tool call — reshape `$result`.
     *
     * Only for calls that reached execution: mail rejected by the charter, or never approved,
     * never gets here.
     */
    public function afterTool(AgentInterface $agent, ToolResult $result): void;
}
