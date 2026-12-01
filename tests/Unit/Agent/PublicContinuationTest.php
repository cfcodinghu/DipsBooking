<?php

declare(strict_types=1);
namespace Tests\Unit\Agent;
use App\Agent\{OperationException, PayloadCipher, PublicContinuation};
use PHPUnit\Framework\TestCase;

final class PublicContinuationTest extends TestCase
{
    public function testContinuationIsBusinessBoundAndCannotBecomeAStaffActor(): void
    {
        $service = new PublicContinuation(new PayloadCipher(str_repeat('x',32)));
        $grant = $service->issue('business-a', 1000);
        $actor = $service->resolve($grant['continuation'], 'business-a', 1001);
        self::assertSame('prospective_customer', $actor->role);
        self::assertSame(['public:read','public:book'], $actor->scopes);
        self::assertNull($actor->customerId);
        self::assertSame($actor->principalId, $service->resolve($grant['continuation'],'business-a',1002)->principalId);
        $this->expectException(OperationException::class);
        $service->resolve($grant['continuation'], 'business-b', 1002);
    }
    public function testExpiredContinuationRequiresFreshDiscovery(): void
    {
        $service = new PublicContinuation(new PayloadCipher(str_repeat('x',32)));
        $grant = $service->issue('business-a',1000);
        $this->expectException(OperationException::class);
        $service->resolve($grant['continuation'],'business-a',8201);
    }
    /**
     * Flip one bit in the decoded bytes (nonce, MAC and ciphertext regions), so the tampered
     * token always differs from the original. Replacing an encoded character could be a no-op
     * when the token already had that character (KI-2 in docs/KNOWN-ISSUES.md).
     *
     * @return iterable<string, array{int}>
     */
    public static function tamperedByteOffsets(): iterable
    {
        yield 'nonce first byte' => [0];
        yield 'nonce last byte' => [SODIUM_CRYPTO_SECRETBOX_NONCEBYTES - 1];
        yield 'mac first byte' => [SODIUM_CRYPTO_SECRETBOX_NONCEBYTES];
        yield 'ciphertext first byte' => [SODIUM_CRYPTO_SECRETBOX_NONCEBYTES + SODIUM_CRYPTO_SECRETBOX_MACBYTES];
        yield 'last byte' => [-1];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('tamperedByteOffsets')]
    public function testTamperedContinuationIsRejected(int $offset): void
    {
        $service = new PublicContinuation(new PayloadCipher(str_repeat('x',32)));
        $token = $service->issue('business-a',1000)['continuation'];
        $tampered = self::flipBit($token, $offset);
        self::assertNotSame($token, $tampered);
        $this->expectException(OperationException::class);
        $service->resolve($tampered, 'business-a',1001);
    }
    public function testUntamperedContinuationStaysValidAfterReencoding(): void
    {
        $service = new PublicContinuation(new PayloadCipher(str_repeat('x',32)));
        $token = $service->issue('business-a',1000)['continuation'];
        $roundTrip = self::encode(self::decode($token));
        self::assertSame($token, $roundTrip);
        self::assertSame('prospective_customer', $service->resolve($roundTrip, 'business-a',1001)->role);
    }
    private static function flipBit(string $token, int $offset): string
    {
        $bytes = self::decode($token);
        $offset = $offset < 0 ? strlen($bytes) + $offset : $offset;
        $bytes[$offset] = chr(ord($bytes[$offset]) ^ 0x01);
        return self::encode($bytes);
    }
    private static function decode(string $token): string
    {
        $bytes = base64_decode(strtr($token, '-_', '+/'), true);
        self::assertIsString($bytes);
        return $bytes;
    }
    private static function encode(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }
}
