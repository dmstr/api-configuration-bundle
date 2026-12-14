<?php
// file generated with AI assistance: Claude Code - 2026-12-14 22:31:10 UTC

declare(strict_types=1);

namespace Dmstr\ApiConfiguration\Tests\State;

use ApiPlatform\Metadata\Get;
use Dmstr\ApiConfiguration\Health\ApiConfigurationHealthChecker;
use Dmstr\ApiConfiguration\State\ApiConfigurationHealthProvider;
use Dmstr\ApiPlatformUtils\Service\UuidResolver;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Uid\Uuid;

/**
 * The health operation answers 404 for an unknown id, like the authorize
 * operation, instead of a 500 from a plain RuntimeException.
 *
 * A unit test: the partial-UUID lookup the provider falls back to uses SQL
 * functions the SQLite test kernel does not have.
 */
final class ApiConfigurationHealthProviderTest extends TestCase
{
    public function testUnknownIdIsNotFound(): void
    {
        $resolver = $this->createStub(UuidResolver::class);
        $resolver->method('findByPartialUuid')->willReturn(null);
        // Never reached for an unknown id; final, so built without constructor
        $checker = (new \ReflectionClass(ApiConfigurationHealthChecker::class))->newInstanceWithoutConstructor();

        $provider = new ApiConfigurationHealthProvider($resolver, $checker);

        $this->expectException(NotFoundHttpException::class);
        $provider->provide(new Get(), ['id' => Uuid::v4()]);
    }
}
