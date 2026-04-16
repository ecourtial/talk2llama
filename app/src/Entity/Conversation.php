<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\ConversationStatus;
use App\Repository\ConversationRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ConversationRepository::class)]
#[ORM\Table(name: 'conversation')]
class Conversation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    #[ORM\Column(length: 255)]
    private string $title = '';

    #[Assert\NotNull]
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private OllamaModel $model;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $lastTalkAt = null;

    #[ORM\Column(enumType: ConversationStatus::class)]
    private ConversationStatus $status = ConversationStatus::WAITING_FOR_RESPONSE;

    /**
     * @var Collection<int, ExchangeRequest>
     */
    #[ORM\OneToMany(mappedBy: 'conversation', targetEntity: ExchangeRequest::class, orphanRemoval: true, cascade: ['persist'])]
    #[ORM\OrderBy(['createdAt' => 'ASC'])]
    private Collection $exchangeRequests;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->exchangeRequests = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): self
    {
        $this->title = $title;

        return $this;
    }

    public function getModel(): OllamaModel
    {
        return $this->model;
    }

    public function setModel(OllamaModel $model): self
    {
        $this->model = $model;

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

    public function getLastTalkAt(): ?\DateTimeImmutable
    {
        return $this->lastTalkAt;
    }

    public function setLastTalkAt(?\DateTimeImmutable $lastTalkAt): self
    {
        $this->lastTalkAt = $lastTalkAt;

        return $this;
    }

    public function getStatus(): ConversationStatus
    {
        return $this->status;
    }

    public function setStatus(ConversationStatus $status): self
    {
        $this->status = $status;

        return $this;
    }

    /**
     * @return Collection<int, ExchangeRequest>
     */
    public function getExchangeRequests(): Collection
    {
        return $this->exchangeRequests;
    }

    public function addExchangeRequest(ExchangeRequest $exchangeRequest): self
    {
        if (!$this->exchangeRequests->contains($exchangeRequest)) {
            $this->exchangeRequests->add($exchangeRequest);
            $exchangeRequest->setConversation($this);
        }

        return $this;
    }
}
