<?php

declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class CreateAnnotationDto
{
    #[Assert\NotBlank]
    public string $targetType = '';

    #[Assert\NotBlank]
    public string $selectedText = '';

    #[Assert\NotBlank]
    public string $comment = '';

    #[Assert\GreaterThanOrEqual(0)]
    public int $startOffset = 0;

    #[Assert\GreaterThanOrEqual(0)]
    public int $endOffset = 0;
}
