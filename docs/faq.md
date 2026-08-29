# AI FAQ {#ai-faq}

## Why did my question run twice? {#send-a-turn}

`deliver($mail)` queues a delivery. `run($mail)` queues another delivery and waits.
Use one of them. Calling `run()` after `deliver()` resubmits the letter.

## Why did `run()` return null? {#null-turn}

Agency returns the latest remaining turn. Discarding the only settled turn leaves an empty
history. `DiscardTurnLetter::of($turnId)` targets the latest turn only. A stale id raises
an exception and leaves history unchanged.

## Can I retry after `run()` throws? {#retry}

Check the turn before resubmitting the question. Agency can save a `RetryInterrupt` and
then propagate the model error. If the thread has turns, inspect
`$agent->thread()->lastTurn()->interrupt`. For a pending retry, send the matching
[continuation](README.md#suspend) to resume the same turn.

Cancelling the coroutine waiting for `run()` raises `Switon\Sync\Exception\WaitCancelledException`.
The agent may still finish the work. Use `$agent->cancel()` to ask it to stop.

## Why did the agent pause again after approval? {#suspend}

Approval permits execution. A tool can then ask for an external result. Check the current
interrupt type and call id each time. In Agency, a mismatched review or reply raises an exception
and leaves the original wait in place. The [resume example](README.md#suspend) shows how to reply.

## Why is `text()` empty when the model did something? {#behavior}

An `AssistantMessage` can contain tool calls or refusal parts without prose. Inspect `$toolCalls`
and `$parts`. A `ToolMessage` carries its data in `$results`. For a user message containing only
media, check `hasMedia()`.

## Who runs a tool? {#who-runs-a-tool}

The model requests a `ToolCall`. The registry resolves the `ToolSchema`, binds arguments and
calls the handler. `ToolSchema::of()` can describe a tool without a local handler.
A `ToolCallDelta` may contain incomplete JSON. Wait for the assembled call.

## Why is a stored tool error an array? {#storage}

A live `ToolResult` can hold a `Throwable`. Serialization keeps its class name and message.
Use `$result->isError` across both representations. Decoding does not recreate a live exception.

## How do I avoid counting a delegated agent twice? {#usage}

`Turn::usageTotals()` includes the child turn's recorded totals through `AsToolResult`.
Use `usageTotals(includeNested: false)` when summing each agent's own records.

With `as_reply: true`, Agency can forward a child's answer directly. If the parent made
one model call to delegate and the child made one to answer, the combined `llmCalls`
count is two. Forwarding the answer adds no model call.

Ordinary tool counts come from result entries, including failed and aborted results.
They cannot tell you how many external operations succeeded.
