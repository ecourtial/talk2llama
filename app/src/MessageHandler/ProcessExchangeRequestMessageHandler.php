<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Entity\ExchangeRequest;
use App\Enum\ConversationStatus;
use App\Message\ProcessExchangeRequestMessage;
use App\Repository\ConversationRepository;
use App\Repository\ExchangeRequestRepository;
use App\Service\OllamaService;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class ProcessExchangeRequestMessageHandler
{
    public function __construct(
        private readonly ExchangeRequestRepository $exchangeRequestRepository,
        private readonly ConversationRepository $conversationRepository,
        private readonly OllamaService $ollamaService,
    ) {
    }

    public function __invoke(ProcessExchangeRequestMessage $message): void
    {
        /** @var ExchangeRequest|null $exchangeRequest */
        $exchangeRequest = $this->exchangeRequestRepository->find($message->getExchangeRequestId());

        if (null === $exchangeRequest) {
            return;
        }

        $conversation = $exchangeRequest->getConversation();

        if (null !== $exchangeRequest->getResponse() || null !== $exchangeRequest->getAnsweredAt()) {
            return;
        }

        if (ConversationStatus::ANSWERED === $conversation->getStatus()) {
            return;
        }

        if (ConversationStatus::WAITING_FOR_RESPONSE !== $conversation->getStatus()) {
            return;
        }

        $conversation->setStatus(ConversationStatus::PROCESSING);
        $this->conversationRepository->save($conversation, true);

        $this->ollamaService->processExchangeRequest($exchangeRequest);
    }
}
