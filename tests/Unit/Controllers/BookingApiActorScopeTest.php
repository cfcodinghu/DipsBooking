<?php

declare(strict_types=1);

namespace Tests\Unit\Controllers;

use App\Controllers\Booking\BookingApiController;
use PHPUnit\Framework\TestCase;

/**
 * createBooking()'s OperationException handler passes $actor to refreshedTimes().
 * The actor must therefore be built before the try block: a future call that
 * throws OperationException ahead of it would otherwise reach the handler with
 * $actor undefined (docs/AUDIT.md 7.2). PHPStan enforces the same since the
 * baseline entry for this variable was removed.
 */
final class BookingApiActorScopeTest extends TestCase
{
    public function testActorIsBuiltBeforeTheTryWhoseHandlerUsesIt(): void
    {
        $method = new \ReflectionMethod(BookingApiController::class, 'createBooking');
        $lines = array_slice(
            file((string) $method->getFileName()),
            $method->getStartLine() - 1,
            $method->getEndLine() - $method->getStartLine() + 1
        );
        $source = implode('', $lines);

        $actor = strpos($source, '$actor = new ActorContext(');
        $try = strpos($source, 'try {');
        $handler = strpos($source, 'catch (OperationException $error)');
        self::assertNotFalse($actor);
        self::assertNotFalse($try);
        self::assertNotFalse($handler);
        self::assertLessThan($try, $actor, 'The actor must be assigned before the try block.');
        self::assertSame(1, substr_count($source, 'try {'), 'One try block guards booking creation.');
        self::assertStringContainsString('$this->refreshedTimes($actor,', substr($source, $handler));
    }
}
