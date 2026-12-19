<?php

declare(strict_types=1);

namespace App\Tests\Fixtures;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * DTO d'exemple, utilisé uniquement pour tester la configuration du sérialiseur.
 */
final class ExempleDto
{
    public function __construct(
        #[Assert\NotBlank]
        public readonly string $libelle = '',
    ) {
    }
}
