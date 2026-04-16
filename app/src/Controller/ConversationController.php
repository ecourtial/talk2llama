<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\ContinueConversationDto;
use App\Dto\StartConversationDto;
use App\Entity\Conversation;
use App\Entity\ExchangeRequest;
use App\Enum\ConversationStatus;
use App\Form\ContinueConversationType;
use App\Form\StartConversationType;
use App\Message\ProcessExchangeRequestMessage;
use App\Repository\ConversationRepository;
use App\Repository\ExchangeRequestRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;

final class ConversationController extends AbstractController
{
    #[Route('/', name: 'app_conversation_index', methods: ['GET'])]
    public function index(Request $request, ConversationRepository $conversationRepository): Response
    {
        $page = max(1, $request->query->getInt('page', 1));

        $pagination = $conversationRepository->findPaginated($page, 50);

        return $this->render('conversation/index.html.twig', [
            'conversations' => $pagination['items'],
            'pagination' => $pagination,
        ]);
    }

    #[Route('/conversation/new', name: 'app_conversation_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        ConversationRepository $conversationRepository,
        MessageBusInterface $messageBus,
    ): Response {
        $data = new StartConversationDto();

        $form = $this->createForm(StartConversationType::class, $data);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if (null === $data->model) {
                throw new \LogicException('Conversation model is required.');
            }

            $now = new \DateTimeImmutable();

            $conversation = new Conversation();
            $conversation
                ->setTitle($data->title)
                ->setModel($data->model)
                ->setStatus(ConversationStatus::WAITING_FOR_RESPONSE)
                ->setLastTalkAt($now)
            ;

            $exchangeRequest = new ExchangeRequest();
            $exchangeRequest
                ->setPrompt($data->prompt)
                ->setErrorMessage(null)
            ;

            $conversation->addExchangeRequest($exchangeRequest);

            $conversationRepository->save($conversation, true);

            if (null === $exchangeRequest->getId()) {
                throw new \LogicException('ExchangeRequest id should be available after flush.');
            }

            $messageBus->dispatch(new ProcessExchangeRequestMessage($exchangeRequest->getId()));

            return $this->redirectToRoute('app_conversation_chat', [
                'id' => $conversation->getId(),
            ]);
        }

        return $this->render('conversation/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/conversation/{id}', name: 'app_conversation_chat', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function chat(int $id, ConversationRepository $conversationRepository): Response
    {
        $conversation = $conversationRepository->findOneWithExchangeRequests($id);

        if (null === $conversation) {
            throw $this->createNotFoundException('Conversation not found.');
        }

        $continueConversationDto = new ContinueConversationDto();
        $continueForm = $this->createForm(ContinueConversationType::class, $continueConversationDto, [
            'action' => $this->generateUrl('app_conversation_continue', ['id' => $conversation->getId()]),
            'method' => 'POST',
        ]);

        return $this->render('conversation/chat.html.twig', [
            'conversation' => $conversation,
            'continueForm' => $continueForm->createView(),
        ]);
    }

    #[Route('/conversation/{id}/continue', name: 'app_conversation_continue', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function continue(
        int $id,
        Request $request,
        ConversationRepository $conversationRepository,
        MessageBusInterface $messageBus,
    ): Response {
        $conversation = $conversationRepository->findOneWithExchangeRequests($id);

        if (null === $conversation) {
            throw $this->createNotFoundException('Conversation not found.');
        }

        if (ConversationStatus::ANSWERED !== $conversation->getStatus()) {
            $this->addFlash('error', 'You must wait for the current answer before sending a new prompt.');

            return $this->redirectToRoute('app_conversation_chat', [
                'id' => $conversation->getId(),
            ]);
        }

        $data = new ContinueConversationDto();

        $form = $this->createForm(ContinueConversationType::class, $data, [
            'action' => $this->generateUrl('app_conversation_continue', ['id' => $conversation->getId()]),
            'method' => 'POST',
        ]);
        $form->handleRequest($request);

        if (!$form->isSubmitted() || !$form->isValid()) {
            return $this->render('conversation/chat.html.twig', [
                'conversation' => $conversation,
                'continueForm' => $form->createView(),
            ], new Response(status: Response::HTTP_UNPROCESSABLE_ENTITY));
        }

        $now = new \DateTimeImmutable();

        $exchangeRequest = new ExchangeRequest();
        $exchangeRequest
            ->setPrompt($data->prompt)
            ->setErrorMessage(null)
        ;

        $conversation
            ->setStatus(ConversationStatus::WAITING_FOR_RESPONSE)
            ->setLastTalkAt($now)
            ->addExchangeRequest($exchangeRequest)
        ;

        $conversationRepository->save($conversation, true);

        if (null === $exchangeRequest->getId()) {
            throw new \LogicException('ExchangeRequest id should be available after flush.');
        }

        $messageBus->dispatch(new ProcessExchangeRequestMessage($exchangeRequest->getId()));

        return $this->redirectToRoute('app_conversation_chat', [
            'id' => $conversation->getId(),
        ]);
    }

    #[Route('/conversation/{id}/status', name: 'app_conversation_status', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function status(
        int $id,
        ConversationRepository $conversationRepository,
        ExchangeRequestRepository $exchangeRequestRepository,
    ): JsonResponse {
        $conversation = $conversationRepository->findOneWithExchangeRequests($id);

        if (null === $conversation) {
            return $this->json([
                'found' => false,
            ], Response::HTTP_NOT_FOUND);
        }

        $lastExchangeRequest = $exchangeRequestRepository->findLastByConversation($conversation);

        if (null === $lastExchangeRequest) {
            return $this->json([
                'found' => true,
                'hasLastExchangeRequest' => false,
            ]);
        }

        $answered = null !== $lastExchangeRequest->getResponse() && null !== $lastExchangeRequest->getAnsweredAt();

        return $this->json([
            'found' => true,
            'hasLastExchangeRequest' => true,
            'conversationStatus' => $conversation->getStatus()->value,
            'answered' => $answered,
            'lastExchangeRequest' => [
                'id' => $lastExchangeRequest->getId(),
                'prompt' => $lastExchangeRequest->getPrompt(),
                'response' => $lastExchangeRequest->getResponse(),
                'createdAt' => $lastExchangeRequest->getCreatedAt()->format('Y-m-d H:i:s'),
                'answeredAt' => $lastExchangeRequest->getAnsweredAt()?->format('Y-m-d H:i:s'),
                'generationTimeSeconds' => $lastExchangeRequest->getGenerationTimeSeconds(),
            ],
        ]);
    }

    #[Route('/conversation/{id}/delete', name: 'app_conversation_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(
        int $id,
        Request $request,
        ConversationRepository $conversationRepository,
    ): RedirectResponse {
        $conversation = $conversationRepository->find($id);

        if (null === $conversation) {
            throw $this->createNotFoundException('Conversation not found.');
        }

        if (!$this->isCsrfTokenValid('delete_conversation_'.$conversation->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $conversationRepository->remove($conversation, true);

        $this->addFlash('success', 'Conversation deleted successfully.');

        return $this->redirectToRoute('app_conversation_index');
    }
}
