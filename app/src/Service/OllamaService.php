<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Conversation;
use App\Entity\ExchangeRequest;
use App\Enum\ConversationStatus;
use App\Repository\ConversationRepository;
use App\Repository\ExchangeRequestRepository;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class OllamaService
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly ExchangeRequestRepository $exchangeRequestRepository,
        private readonly ConversationRepository $conversationRepository,
        private readonly string $ollamaBaseUrl,
    ) {
    }

    public function processExchangeRequest(ExchangeRequest $exchangeRequest): void
    {
        $conversation = $exchangeRequest->getConversation();
        $startedAt = microtime(true);

        try {
            $messages = $this->buildMessages($conversation);
            $model = $conversation->getModel();

            $response = $this->httpClient->request(
                'POST',
                rtrim($this->ollamaBaseUrl, '/').'/api/chat',
                [
                    'json' => [
                        'model' => $model->getCode(),
                        'messages' => $messages,
                        'stream' => false,
                    ],
                    'timeout' => 1200,        // 20 minutes idle timeout
                    'max_duration' => 1210,   // optional safety cap
                ]
            );

            $payload = $response->toArray();
            /** @var array<string, mixed> $payload */
            $answer = $this->extractAnswer($payload);

            $finishedAt = new \DateTimeImmutable();
            $generationTimeSeconds = (int) max(1, round(microtime(true) - $startedAt));

            $exchangeRequest
                ->setResponse($answer)
                ->setAnsweredAt($finishedAt)
                ->setGenerationTimeSeconds($generationTimeSeconds)
                ->setErrorMessage(null)
            ;

            $conversation
                ->setStatus(ConversationStatus::ANSWERED)
                ->setLastTalkAt($finishedAt)
            ;

            $this->exchangeRequestRepository->save($exchangeRequest);
            $this->conversationRepository->save($conversation, true);
        } catch (\Throwable $throwable) {
            $exchangeRequest->setErrorMessage($throwable->getMessage());

            $conversation->setStatus(ConversationStatus::WAITING_FOR_RESPONSE);

            $this->exchangeRequestRepository->save($exchangeRequest);
            $this->conversationRepository->save($conversation, true);

            throw new \RuntimeException(sprintf('Failed to process ExchangeRequest #%d: %s', $exchangeRequest->getId() ?? 0, $throwable->getMessage()), previous: $throwable);
        }
    }

    /**
     * @return list<array{role: string, content: string}>
     */
    private function buildMessages(Conversation $conversation): array
    {
        $messages = [];

        foreach ($this->exchangeRequestRepository->findByConversation($conversation) as $exchangeRequest) {
            $messages[] = [
                'role' => 'user',
                'content' => $exchangeRequest->getPrompt(),
            ];

            if (null !== $exchangeRequest->getResponse()) {
                $messages[] = [
                    'role' => 'assistant',
                    'content' => $exchangeRequest->getResponse(),
                ];
            }
        }

        return $messages;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function extractAnswer(array $payload): string
    {
        $message = $payload['message'] ?? null;

        if (!is_array($message)) {
            throw new \RuntimeException('Ollama response does not contain a valid message.');
        }

        $content = $message['content'] ?? null;

        if (!$content instanceof \Stringable && !is_string($content)) {
            throw new \RuntimeException('Ollama response does not contain a valid message content.');
        }

        $answer = trim((string) $content);

        if ('' === $answer) {
            throw new \RuntimeException('Ollama response is empty.');
        }

        return $answer;
    }
}
