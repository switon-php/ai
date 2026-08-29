# Design Rationale {#design-rationale}

## Why separate a delivery from a turn? {#core-problem}

A user asks the agent to schedule a meeting. The model asks a tool to collect a time.
The host requires approval before showing the form. Later, the user chooses a time.

| Inbox delivery | What changes in the same turn? |
| --- | --- |
| User question | The assistant requests the tool. The turn suspends for review. |
| Approval | The tool may now run. It needs a form reply, so the turn suspends again. |
| Form reply | The result satisfies the pending call. The model can now answer. |

Each `run()` can return while the turn still has work to do. A delivery event tells the host
that one submission has finished. `Turn::isSettled()` answers whether the whole turn has ended.
Counting deliveries as turns would count this request three times.

## Why keep the question separate from model context? {#primary-goal}

A host might append an order record to “When will it arrive?” A transcript should still
attribute only the question to the user. `AskPart` marks the user's words. Other `TextPart`
objects supply additional model context. Both travel with the same `UserMessage`.

A host can also attach a `PinnedPart` to a `UserSignal`. The model sees the text after the
signal envelope. The default reader line shows only the signal label and body.

This distinction survives history folding. `FoldedMessage::text()` gives the excerpt.
`wire()` also includes the nonempty pinned text. Each `PinnedPart` has an id so the folding
code can replace an earlier version without showing that id to the model. Storage preserves
the typed parts so a later rewrite can still identify them.

## Where does a background result belong? {#background-reports}

A worker may finish while the parent is waiting for approval. Starting another turn at that
point would move the pending call out of reach of its continuation. Agency lets the worker
wait until the parent can accept its report.

The next model input carries a `TaskFinishPart`. A UI can read `$part->signal` to update
the task independently of the user's words. If the parent finishes before another model
request, the same `TaskFinishSignal` opens a separate turn. Pending reports live in memory
until accepted. See [background delegation](https://github.com/switon-php/agency/blob/main/docs/async-delegation.md#receive-a-background-result).

## Why preserve a partially completed tool batch? {#core-choice}

Suppose the assistant requests two tools. The first returns a result and the second pauses.
Both results belong to the next `ToolMessage`. The pending completion already holds the first
result. A matching reply can fill the gap without repeating the first operation.

If the turn must close instead, `Turn::close()` preserves completed results and supplies
`ToolAbortedException` results for missing calls before recording the closing signal.
Closing clears the pending interrupt. The following request can see the outcome of every call.

## Why separate a profile from a charter? {#trade-off}

A `Profile` describes the agent's configured role. A `Segment` contributes prompt text and tool names.
A `Charter` contains the assembled prompt and tool schemas for the active agent.
Agency shares that object until it is invalidated. When available tools change, calling
`invalidate()` lets the next `charter()` read rebuild it from the current inputs.

## See also {#see-also}

- [Guide](README.md#ai-package)
- [FAQ](faq.md#ai-faq)
