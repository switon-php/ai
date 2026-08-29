# Switon AI Package

[![CI](https://img.shields.io/github/actions/workflow/status/switon-php/ai/ci.yml?branch=main&label=CI)](https://github.com/switon-php/ai/actions/workflows/ci.yml) [![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-777BB4)](https://www.php.net/)

A user asks one question. The model requests a tool, waits for approval, then needs a reply
from a form. How many conversation turns is that? **One.** Each delivery can stop at a
different point in the same turn.

`switon/ai` defines the PHP types shared by Switon agents, model providers, tools and thread storage.

## Highlights

- Keep the user's words separate from context added for the model.
- Match a tool result to its call even when several calls share the same name.
- Save why a turn paused and resume it without adding a fake user message.
- Count delegated work separately when each agent records its own usage.

## Installation

```bash
composer require switon/ai
```

## Quick Start

Try the message contract locally. This example needs no model, credentials or running agent.

```php
use Switon\Ai\Message\UserMessage;
use Switon\Ai\Part\TextPart;

$message = UserMessage::of('When will it arrive?', [TextPart::of('Order 42 shipped Monday.')]);

echo $message->text();     // When will it arrive?
$blocks = $message->wire(); // Two text blocks, in order.
```

## Documentation

- [Guide](docs/README.md) — Follow one request through the inbox, model and tools.
- [Design](docs/design.md) — Why can one message have different reader, model and storage representations?
- [FAQ](docs/faq.md) — Why did a request run twice, pause again or return no text?

## License

MIT.
