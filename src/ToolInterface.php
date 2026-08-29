<?php

declare(strict_types=1);

namespace Switon\Ai;

use Switon\Ai\Suspension\Interrupt;
use Switon\Core\Attribute\AiEntry;

/**
 * In-process handler for model tool calling. `$name` is the wire ID. Returning null from `schema()` disables the tool.
 *
 * Prefer extending an abstract-tool base (`isReadonly` default false).
 *
 * The registry retains `ToolCall` bookkeeping. A handler receives the agent,
 * the live call (ID, name and stop poll) and bound arguments. The loop persists
 * a returned interrupt on the turn.
 *
 * Guidance: Read workspace, spill root and charter from the supplied agent.
 *
 * Road-signs:
 * - tool implementation: AbstractTool
 * - argument binding: ArgumentBinderInterface
 * - agent tool selection / dispatch: ToolsInterface (switon/tooling)
 * - remote MCP calls: McpCallTool (switon/mcp-client)
 * - turn suspension: Interrupt
 *
 * @see \Switon\Tooling\ArgumentBinderInterface
 * @see \Switon\Tooling\AbstractTool
 * @see \Switon\Tooling\ToolsInterface::call()
 * @see \Switon\Tooling\Tools
 * @see \Switon\Mcp\ToolInterface Publish a tool on an MCP server (switon/mcp)
 * @see \Switon\McpClient\Tool\McpCallTool
 * @see \Switon\Ai\Suspension\Interrupt
 */
#[AiEntry('agent-tool')]
interface ToolInterface
{
    public function schema(string $name): ?ToolSchema;

    /**
     * Handler body. Return `string` / `array`, {@see ToolResult}, or {@see Interrupt};
     * registry wraps — {@see \Switon\Tooling\ToolsInterface::call()}.
     *
     * Guidance: between chunks, stop early if `$agent->isCancelled() || $call->cancelled`.
     *
     * @param array<string, mixed> $arguments Bound arguments ({@see \Switon\Tooling\ArgumentBinderInterface::bind()})
     */
    public function call(AgentInterface $agent, ToolCall $call, array $arguments): mixed;

    /**
     * Transcript may omit this call and its result. Default false.
     *
     * @param array<string, mixed> $arguments
     */
    public function isReadonly(string $name, array $arguments): bool;
}
