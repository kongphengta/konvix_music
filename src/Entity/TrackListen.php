<?php

namespace App\Entity;

use App\Repository\TrackListenRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TrackListenRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_TRACK_LISTEN_SESSION_DAY', fields: ['track', 'sessionHash', 'listenedOn'])]
class TrackListen
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Track $track = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $listener = null;

    #[ORM\Column(length: 64)]
    private ?string $sessionHash = null;

    #[ORM\Column(type: 'date_immutable')]
    private ?\DateTimeImmutable $listenedOn = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->listenedOn = new \DateTimeImmutable('today');
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTrack(): ?Track
    {
        return $this->track;
    }

    public function setTrack(?Track $track): static
    {
        $this->track = $track;

        return $this;
    }

    public function getListener(): ?User
    {
        return $this->listener;
    }

    public function setListener(?User $listener): static
    {
        $this->listener = $listener;

        return $this;
    }

    public function getSessionHash(): ?string
    {
        return $this->sessionHash;
    }

    public function setSessionHash(string $sessionHash): static
    {
        $this->sessionHash = $sessionHash;

        return $this;
    }

    public function getListenedOn(): ?\DateTimeImmutable
    {
        return $this->listenedOn;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
