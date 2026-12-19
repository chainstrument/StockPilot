<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Tests\Fixtures\ExempleDto;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Serializer\Exception\ExtraAttributesException;
use Symfony\Component\Serializer\SerializerInterface;

/**
 * Les DTO de l'API refusent les champs inconnus : un client ne peut pas
 * glisser un champ non prévu (par exemple un rôle) dans une requête.
 */
final class SerializerConfigTest extends KernelTestCase
{
    public function testChampConnuAccepte(): void
    {
        $dto = $this->serializer()->deserialize('{"libelle": "Marteau"}', ExempleDto::class, 'json');

        self::assertSame('Marteau', $dto->libelle);
    }

    public function testChampInconnuRefuse(): void
    {
        $this->expectException(ExtraAttributesException::class);

        $this->serializer()->deserialize('{"libelle": "Marteau", "role": "ROLE_ADMIN"}', ExempleDto::class, 'json');
    }

    private function serializer(): SerializerInterface
    {
        return static::getContainer()->get(SerializerInterface::class);
    }
}
