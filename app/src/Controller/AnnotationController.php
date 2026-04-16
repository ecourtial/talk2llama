<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\CreateAnnotationDto;
use App\Entity\Annotation;
use App\Enum\AnnotationTargetType;
use App\Repository\AnnotationRepository;
use App\Repository\ExchangeRequestRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class AnnotationController extends AbstractController
{
    #[Route('/exchange-request/{id}/annotations', name: 'app_annotation_create', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function create(
        int $id,
        Request $request,
        ExchangeRequestRepository $exchangeRequestRepository,
        AnnotationRepository $annotationRepository,
        ValidatorInterface $validator,
    ): JsonResponse {
        $exchangeRequest = $exchangeRequestRepository->find($id);

        if (null === $exchangeRequest) {
            return $this->json([
                'success' => false,
                'error' => 'Exchange request not found.',
            ], Response::HTTP_NOT_FOUND);
        }

        $payload = json_decode($request->getContent(), true);

        if (!is_array($payload)) {
            return $this->json([
                'success' => false,
                'error' => 'Invalid JSON payload.',
            ], Response::HTTP_BAD_REQUEST);
        }

        $dto = new CreateAnnotationDto();
        $dto->targetType = is_string($payload['targetType'] ?? null) ? $payload['targetType'] : '';
        $dto->selectedText = is_string($payload['selectedText'] ?? null) ? $payload['selectedText'] : '';
        $dto->comment = is_string($payload['comment'] ?? null) ? $payload['comment'] : '';
        $dto->startOffset = is_int($payload['startOffset'] ?? null) ? $payload['startOffset'] : -1;
        $dto->endOffset = is_int($payload['endOffset'] ?? null) ? $payload['endOffset'] : -1;

        $errors = $validator->validate($dto);

        if (count($errors) > 0) {
            return $this->json([
                'success' => false,
                'error' => (string) $errors,
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $targetType = AnnotationTargetType::tryFrom($dto->targetType);

        if (null === $targetType) {
            return $this->json([
                'success' => false,
                'error' => 'Invalid target type.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if ($dto->endOffset < $dto->startOffset) {
            return $this->json([
                'success' => false,
                'error' => 'Invalid selection offsets.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $annotation = new Annotation();
        $annotation
            ->setExchangeRequest($exchangeRequest)
            ->setTargetType($targetType)
            ->setSelectedText($dto->selectedText)
            ->setComment($dto->comment)
            ->setStartOffset($dto->startOffset)
            ->setEndOffset($dto->endOffset)
        ;

        $annotationRepository->save($annotation, true);

        return $this->json([
            'success' => true,
            'annotation' => [
                'id' => $annotation->getId(),
                'targetType' => $annotation->getTargetType()->value,
                'selectedText' => $annotation->getSelectedText(),
                'comment' => $annotation->getComment(),
                'startOffset' => $annotation->getStartOffset(),
                'endOffset' => $annotation->getEndOffset(),
                'createdAt' => $annotation->getCreatedAt()->format('Y-m-d H:i:s'),
            ],
        ]);
    }

    #[Route('/annotation/{id}/delete', name: 'app_annotation_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(
        int $id,
        Request $request,
        AnnotationRepository $annotationRepository,
    ): RedirectResponse {
        $annotation = $annotationRepository->find($id);

        if (null === $annotation) {
            throw $this->createNotFoundException('Annotation not found.');
        }

        if (
            !$this->isCsrfTokenValid(
                'delete_annotation_'.$annotation->getId(),
                (string) $request->request->get('_token')
            )
        ) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $conversation = $annotation->getExchangeRequest()->getConversation();

        $annotationRepository->remove($annotation, true);

        $this->addFlash('success', 'Annotation deleted successfully.');

        return $this->redirectToRoute('app_conversation_chat', [
            'id' => $conversation->getId(),
        ]);
    }
}
