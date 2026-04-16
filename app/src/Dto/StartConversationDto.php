<?php

declare(strict_types=1);

namespace App\Dto;

use App\Entity\OllamaModel;
use Symfony\Component\Validator\Constraints as Assert;

final class StartConversationDto
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    public string $title = '';

    #[Assert\NotNull]
    public ?OllamaModel $model = null;

    #[Assert\NotBlank]
    public string $prompt = '';
}
