# AI Package {#ai-package}

`switon/ai` defines the values and interfaces that let a host, model adapter, tool handler and
thread store share a conversation. You can construct and inspect these values without a running agent.

**Key features:**

| Question | Start here |
| --- | --- |
| What arrived in the inbox? | `Envelope` carries a `Letter`, model id and optional effort. |
| What did the user ask? | `UserMessage::text()` reads the parts marked as the user's own words. |
| What is the model allowed to use? | `Charter` holds the current prompt, tool schemas and tool choice. |
| What happened during the request? | `Thread` contains ordered `Turn` objects. Each turn contains `Completion` steps. |
| What is the host waiting for? | A suspended turn carries an `Interrupt`. Send its matching `Continuation`. |

## Installation {#installation}

Requires PHP 8.3+ and `ext-mbstring`.

```bash
composer require switon/ai
```

## Quick Start {#quick-start}

Build the first step locally. `Envelope::of()` converts a string to a `UserMessage`.
Here `main` is an example model id. Creating the objects makes no model request.

```php
use Switon\Ai\Completion;
use Switon\Ai\Envelope;
use Switon\Ai\Thread;
use Switon\Ai\Turn;

$mail = Envelope::of('When will order 42 arrive?', 'main');
$step = Completion::of($mail->letter);
$thread = Thread::of('example');
$thread->turns[] = Turn::of('turn-1', [$step], model: $mail->model);

echo $thread->lastCompletion()->input->text();
```

A host normally builds that history for you. To submit the question, use an existing
`Switon\Ai\AgentInterface` whose worker the host has started. Choose **one** method per delivery.

```php
use Switon\Ai\Envelope;

$turn = $agent->run(Envelope::of('When will order 42 arrive?', 'main'));
if ($turn?->interrupt !== null) {
    $wait = $turn->interrupt;
} elseif ($turn !== null) {
    $answer = $turn->lastCompletion()->output?->text();
}
```

For a user question, `deliver()` returns once the inbox accepts the envelope. Both methods can
wait for inbox space. Only `run()` waits for the outcome of that delivery. A model failure can
[leave a retry pending](faq.md#retry) even when `run()` throws.

## Core Concepts {#core-concepts}

### What belongs in the inbox? {#envelope}

In Agency, a new `UserMessage` starts a turn and supersedes unfinished work. An application
can send a `UserSignal` to start a turn for an event. [Background reports](design.md#background-reports)
can join an existing turn. Assistant replies and tool results belong to the loop.

To resume a wait, deliver a matching `Continuation`. To remove the latest settled turn from
working history, send a `DiscardTurnLetter`. These control letters stay out of the model transcript.

### How many steps make a turn? {#turn}

Consider a shipping lookup. The first model response requests a tool. The next model request
uses the tool result as its input. Both steps belong to the same turn.

```php
use Switon\Ai\Completion;
use Switon\Ai\Message\AssistantMessage;
use Switon\Ai\Message\ToolMessage;
use Switon\Ai\Message\UserMessage;
use Switon\Ai\ToolCall;
use Switon\Ai\ToolResult;
use Switon\Ai\Turn;
use Switon\Ai\TurnStatus;

$call = new ToolCall('call-1', 'shipping', ['order' => 42]);
$first = Completion::of(UserMessage::of('When will it arrive?'), new AssistantMessage(toolCalls: [$call]));
$result = ToolResult::of($call, ['arrival' => 'Friday']);
$second = Completion::of(ToolMessage::of([$result]), new AssistantMessage('Friday.'));
$second->step = 2;

$turn = Turn::of('turn-1', [$first, $second], TurnStatus::Completed);
echo $turn->lastCompletion()->output->text(); // Friday.
```

This example supplies both model outputs. In a real loop the caller appends a `Completion`
with an input and a null output. `LlmInterface::complete()` or `stream()` fills that same object.
`StreamDelta` carries incremental output. Wait for the completed tool call before using its arguments.

### What does a message contain? {#messages}

A `Message` represents one entry in the conversation. A `ContentPart` is one piece of a message
or tool result. A `Signal` is a message describing an event.

- `text()` is the reader's view. `UserMessage::of()` marks the opening question as an `AskPart`.
- `wire()` supplies text blocks to provider adapters. Extra `TextPart` context can appear here
  without appearing in the user's question. Adapters handle media and tool data separately.
- `jsonSerialize()` supplies storage fields, including concrete class names and local attributes.
  Use `decode()` only with trusted internal records.

A `ToolMessage` holds results in `$results`. Match by call id. `ToolResult::of()` copies the
id and name from the call. A tool returning a `Throwable` as result content sets `isError`.

### How does a paused turn continue? {#suspend}

Read `$turn->interrupt`. The following pairs live in `Switon\Ai\Suspension`.

| Waiting for | Interrupt | Host response |
| --- | --- | --- |
| Permission to run a tool | `ToolReviewInterrupt` | `ToolReviewContinuation::allow($callId)` or `deny($callId, $reason)` |
| An external result | `ToolReplyInterrupt` | `ToolReplyContinuation::of($callId, $reply)` |
| A retry decision | `RetryInterrupt` | `RetryContinuation::of()` to accept, or pass `RetryContinuation::DECISION_REJECT` |

For example, once the host has collected a reply, submit it against the pending call.

```php
use Switon\Ai\Envelope;
use Switon\Ai\Suspension\ToolReplyContinuation;
use Switon\Ai\Suspension\ToolReplyInterrupt;

if ($turn?->interrupt instanceof ToolReplyInterrupt) {
    $mail = ToolReplyContinuation::of($turn->interrupt->callId, $reply);
    $turn = $agent->run(Envelope::of($mail, $turn->model, $turn->effort));
}
```

Check the returned turn again. Approval can lead to a second wait for the tool's actual result.
`Running` and `Suspended` are open states. `Completed`, `Cancelled` and `Aborted` are settled.

## Keep in Mind {#keep-in-mind}

- `switon/agency` drives the inbox and loop. `switon/llm` implements model calls.
- `switon/tooling` binds arguments and dispatches tools. `switon/thread` handles storage and history folding.
- `Thread::of('example')` creates an empty, in-memory thread. Access the first or last step only after adding one.

## Next {#next}

- [Design rationale](design.md#design-rationale) explains the boundaries behind the types.
- [FAQ](faq.md#ai-faq) covers repeated deliveries, empty output and usage accounting.
