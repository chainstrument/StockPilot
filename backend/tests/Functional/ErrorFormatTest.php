<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * ENF-06 : les erreurs de l'API sont au format application/problem+json et,
 * hors débogage, ne révèlent aucun détail interne.
 */
final class ErrorFormatTest extends WebTestCase
{
    public function testErreurAuFormatProblemJson(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/route-inexistante', server: ['HTTP_ACCEPT' => 'text/html']);

        self::assertResponseStatusCodeSame(404);
        self::assertResponseHeaderSame('Content-Type', 'application/problem+json');

        $problem = $this->decode((string) $client->getResponse()->getContent());
        self::assertSame(404, $problem['status']);
        self::assertArrayHasKey('type', $problem);
        self::assertArrayHasKey('title', $problem);
        self::assertArrayHasKey('detail', $problem);
    }

    public function testAucuneTraceHorsDebogage(): void
    {
        $client = static::createClient(['debug' => false]);
        $client->request('GET', '/api/route-inexistante');

        self::assertResponseStatusCodeSame(404);

        $content = (string) $client->getResponse()->getContent();
        $problem = $this->decode($content);
        self::assertArrayNotHasKey('trace', $problem);
        self::assertArrayNotHasKey('class', $problem);
        self::assertStringNotContainsString('Symfony\\', $content);
        self::assertStringNotContainsString('route-inexistante', $content);
    }

    public function testRouteHorsApiNonConcernee(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/doc');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'text/html; charset=UTF-8');
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(string $json): array
    {
        $data = json_decode($json, true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($data);

        return $data;
    }
}
