<?php

declare(strict_types=1);

namespace Switon\Ai\Part;

use JsonSerializable;
use Switon\Core\Attribute\AiEntry;

/**
 * One typed block stored in a message or tool-result part list.
 *
 * Storage records the concrete class. Provider adapters encode the supported parts.
 *
 * Road-signs:
 * - reader-visible question: AskPart
 * - model context: TextPart
 * - retained across context folds: PinnedPart
 * - media references: MediaPart
 * - background task reports: TaskFinishPart
 * - model refusal: RefusalPart
 *
 * @see \Switon\Agency\Thread\TaskFinishPart
 * @see \Switon\Ai\Part\AskPart
 * @see \Switon\Ai\Part\TextPart
 * @see \Switon\Ai\Part\PinnedPart
 * @see \Switon\Ai\Part\MediaPart
 * @see \Switon\Ai\Part\RefusalPart
 */
#[AiEntry('content-part', 'multimodal')]
abstract class ContentPart implements JsonSerializable
{
    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return ['class' => static::class] + get_object_vars($this);
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function decode(array $data): static
    {
        $part = new static();
        foreach ($data as $key => $value) {
            if (!property_exists($part, $key)) {
                continue;
            }
            $part->$key = $value;
        }

        return $part;
    }
}
