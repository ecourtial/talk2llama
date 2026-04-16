<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\AnnotationTargetType;
use App\Repository\AnnotationRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: AnnotationRepository::class)]
#[ORM\Table(name: 'annotation')]
class Annotation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'annotations')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ExchangeRequest $exchangeRequest;

    #[ORM\Column(enumType: AnnotationTargetType::class)]
    private AnnotationTargetType $targetType;

    #[Assert\NotBlank]
    #[ORM\Column(type: 'text')]
    private string $selectedText = '';

    #[Assert\NotBlank]
    #[ORM\Column(type: 'text')]
    private string $comment = '';

    #[ORM\Column]
    private int $startOffset = 0;

    #[ORM\Column]
    private int $endOffset = 0;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getExchangeRequest(): ExchangeRequest
    {
        return $this->exchangeRequest;
    }

    public function setExchangeRequest(ExchangeRequest $exchangeRequest): self
    {
        $this->exchangeRequest = $exchangeRequest;

        return $this;
    }

    public function getTargetType(): AnnotationTargetType
    {
        return $this->targetType;
    }

    public function setTargetType(AnnotationTargetType $targetType): self
    {
        $this->targetType = $targetType;

        return $this;
    }

    public function getSelectedText(): string
    {
        return $this->selectedText;
    }

    public function setSelectedText(string $selectedText): self
    {
        $this->selectedText = $selectedText;

        return $this;
    }

    public function getComment(): string
    {
        return $this->comment;
    }

    public function setComment(string $comment): self
    {
        $this->comment = $comment;

        return $this;
    }

    public function getStartOffset(): int
    {
        return $this->startOffset;
    }

    public function setStartOffset(int $startOffset): self
    {
        $this->startOffset = $startOffset;

        return $this;
    }

    public function getEndOffset(): int
    {
        return $this->endOffset;
    }

    public function setEndOffset(int $endOffset): self
    {
        $this->endOffset = $endOffset;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): self
    {
        $this->createdAt = $createdAt;

        return $this;
    }
}
