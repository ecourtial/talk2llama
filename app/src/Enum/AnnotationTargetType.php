<?php

declare(strict_types=1);

namespace App\Enum;

enum AnnotationTargetType: string
{
    case PROMPT = 'PROMPT';
    case RESPONSE = 'RESPONSE';
}
