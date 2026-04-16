<?php

declare(strict_types=1);

namespace App\Enum;

enum ConversationStatus: string
{
    case WAITING_FOR_RESPONSE = 'WAITING_FOR_RESPONSE';
    case PROCESSING = 'PROCESSING';
    case ANSWERED = 'ANSWERED';
}
