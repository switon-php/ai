<?php

declare(strict_types=1);

namespace Switon\Ai\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use Switon\Ai\Part\PinnedPart;
use Switon\Ai\Tests\TestCase;
use Switon\Core\Json;
use Switon\Ai\Signal\UserSignal;

#[CoversClass(UserSignal::class)]
class UserSignalTest extends TestCase
{
    public function testConstructsGenericSignalEnvelope(): void
    {
        $message = new UserSignal(
            'skill_load',
            ['id' => 'demo'],
            'Loaded skill.',
        );

        $this->assertSame('skill_load', $message->name);
        $this->assertSame('demo', $message->fields['id']);
        $this->assertSame('Loaded skill.', $message->body);
        $this->assertSame('skill_load', $message->label());
        $this->assertSame('[skill_load] Loaded skill.', $message->text());
        $this->assertStringContainsString('[signal:skill_load]', $message->wire()[0]['text']);
    }

    public function testUserSignalPreservesModelOnlyPinsThroughStorageAndClone(): void
    {
        $original = new UserSignal('notice', ['count' => 2], 'Continue.', [
            new PinnedPart('empty', ''),
            new PinnedPart('policy', 'Keep this'),
        ]);
        $restored = UserSignal::decode(Json::parse(Json::stringify($original)));

        self::assertInstanceOf(PinnedPart::class, $restored->parts[1]);
        self::assertSame('policy', $restored->parts[1]->id);
        self::assertSame('[notice] Continue.', $restored->text());
        self::assertSame([
            ['type' => 'text', 'text' => "[signal:notice]\ncount: 2\n\nContinue.\n\nKeep this"],
        ], $restored->wire());

        $copy = clone $restored;
        $copy->parts[1]->text = 'Changed';
        self::assertSame('Keep this', $restored->parts[1]->text);
    }

    public function testJsonSerializeShape(): void
    {
        $message = new UserSignal('demo', ['key' => 'value'], 'body');
        $json = $message->jsonSerialize();

        $this->assertSame(UserSignal::class, $json['class']);
        $this->assertSame('demo', $json['name']);
        $this->assertSame('value', $json['fields']['key']);
        $this->assertSame('body', $json['body']);
        $this->assertArrayNotHasKey('headline', $json);
    }
}
