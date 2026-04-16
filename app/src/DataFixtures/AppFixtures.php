<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Annotation;
use App\Entity\Conversation;
use App\Entity\ExchangeRequest;
use App\Entity\OllamaModel;
use App\Enum\AnnotationTargetType;
use App\Enum\ConversationStatus;
use App\Repository\AnnotationRepository;
use App\Repository\ConversationRepository;
use App\Repository\OllamaModelRepository;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class AppFixtures extends Fixture
{
    public function __construct(
        private readonly ConversationRepository $conversationRepository,
        private readonly OllamaModelRepository $ollamaModelRepository,
        private readonly AnnotationRepository $annotationRepository,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $ollama3Model = new OllamaModel();
        $ollama3Model->setCode('llama3.1:8b');
        $ollama3Model->setLabel('llama3.1:8b');
        $ollama3Model->setEnabled(true);

        $granite3Model = new OllamaModel();
        $granite3Model->setCode('granite3.2');
        $granite3Model->setLabel('granite3.2');
        $granite3Model->setEnabled(true);

        $this->ollamaModelRepository->save($ollama3Model);
        $this->ollamaModelRepository->save($granite3Model, true);

        $conversation1 = new Conversation();
        $conversation1->setTitle('Small computation');
        $conversation1->setModel($ollama3Model);
        $conversation1->setStatus(ConversationStatus::WAITING_FOR_RESPONSE);

        $talk1 = new ExchangeRequest();
        $talk1->setPrompt('What is the sum of 4 and 6?');
        $talk1->setCreatedAt(new \DateTimeImmutable('2026-01-01 07:28:00'));
        $talk1->setConversation($conversation1);
        $talk1->setAnsweredAt(new \DateTimeImmutable('2026-01-01 07:30:00'));
        $talk1->setGenerationTimeSeconds(20);
        $talk1->setResponse('10');

        $talk2 = new ExchangeRequest();
        $talk2->setPrompt('And if you add 2 to this result, what will it be?');
        $talk2->setCreatedAt(new \DateTimeImmutable('2026-01-01 07:33:00'));
        $talk2->setConversation($conversation1);

        $conversation1->addExchangeRequest($talk1);
        $conversation1->addExchangeRequest($talk2);
        $conversation1->setLastTalkAt($talk2->getCreatedAt());

        $this->conversationRepository->save($conversation1, true);

        $annotation1 = new Annotation();
        $annotation1->setSelectedText('10');
        $annotation1->setStartOffset(0);
        $annotation1->setEndOffset(2);
        $annotation1->setExchangeRequest($talk1);
        $annotation1->setComment('Result is good.');
        $annotation1->setTargetType(AnnotationTargetType::RESPONSE);
        $annotation1->setCreatedAt(new \DateTimeImmutable('2026-01-01 07:39:00'));

        $this->annotationRepository->save($annotation1, true);
    }
}
