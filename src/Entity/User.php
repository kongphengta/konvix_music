<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: '`user`')]
#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_EMAIL', fields: ['email'])]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100, unique: true)]
    private ?string $username = null;

    #[ORM\Column(length: 100)]
    private ?string $firstName = null;

    #[ORM\Column(length: 100)]
    private ?string $lastName = null;

    #[ORM\Column(length: 180, unique: true)]
    private ?string $email = null;

    #[ORM\Column(type: 'boolean')]
    private bool $isVerified = false;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $verifiedAt = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    /**
     * @var list<string> The user roles
     */
    #[ORM\Column]
    private array $roles = [];

    /**
     * @var string The hashed password
     */
    #[ORM\Column]
    private ?string $password = null;

    #[ORM\OneToOne(mappedBy: 'user', targetEntity: ArtistProfile::class, cascade: ['persist', 'remove'])]
    private ?ArtistProfile $artistProfile = null;

    /**
     * @var Collection<int, UserVerification>
     */
    #[ORM\OneToMany(mappedBy: 'user', targetEntity: UserVerification::class, cascade: ['persist', 'remove'])]
    private Collection $verificationCodes;

    /**
     * @var Collection<int, Track>
     */
    #[ORM\OneToMany(mappedBy: 'artist', targetEntity: Track::class, cascade: ['persist', 'remove'])]
    private Collection $tracks;

    /**
     * @var Collection<int, Favorite>
     */
    #[ORM\OneToMany(mappedBy: 'user', targetEntity: Favorite::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $favorites;

    /**
     * @var Collection<int, TrackComment>
     */
    #[ORM\OneToMany(mappedBy: 'author', targetEntity: TrackComment::class, cascade: ['remove'], orphanRemoval: true)]
    private Collection $trackComments;

    /**
     * @var Collection<int, ArtistSubscription>
     */
    #[ORM\OneToMany(mappedBy: 'listener', targetEntity: ArtistSubscription::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $artistSubscriptions;

    /**
     * @var Collection<int, ArtistSubscription>
     */
    #[ORM\OneToMany(mappedBy: 'artist', targetEntity: ArtistSubscription::class, cascade: ['remove'], orphanRemoval: true)]
    private Collection $subscribers;

    /** @var Collection<int, Playlist> */
    #[ORM\OneToMany(mappedBy: 'owner', targetEntity: Playlist::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $playlists;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->verificationCodes = new ArrayCollection();
        $this->tracks = new ArrayCollection();
        $this->favorites = new ArrayCollection();
        $this->trackComments = new ArrayCollection();
        $this->artistSubscriptions = new ArrayCollection();
        $this->subscribers = new ArrayCollection();
        $this->playlists = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUsername(): ?string
    {
        return $this->username;
    }

    public function setUsername(string $username): static
    {
        $this->username = $username;

        return $this;
    }

    public function getFirstName(): ?string
    {
        return $this->firstName;
    }

    public function setFirstName(string $firstName): static
    {
        $this->firstName = $firstName;

        return $this;
    }

    public function getLastName(): ?string
    {
        return $this->lastName;
    }

    public function setLastName(string $lastName): static
    {
        $this->lastName = $lastName;

        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    public function isVerified(): bool
    {
        return $this->isVerified;
    }

    public function setIsVerified(bool $isVerified): static
    {
        $this->isVerified = $isVerified;

        if ($isVerified && $this->verifiedAt === null) {
            $this->verifiedAt = new \DateTimeImmutable();
        }

        return $this;
    }

    public function getVerifiedAt(): ?\DateTimeImmutable
    {
        return $this->verifiedAt;
    }

    public function setVerifiedAt(?\DateTimeImmutable $verifiedAt): static
    {
        $this->verifiedAt = $verifiedAt;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    public function getArtistProfile(): ?ArtistProfile
    {
        return $this->artistProfile;
    }

    public function setArtistProfile(?ArtistProfile $artistProfile): static
    {
        $this->artistProfile = $artistProfile;

        if ($artistProfile !== null && $artistProfile->getUser() !== $this) {
            $artistProfile->setUser($this);
        }

        return $this;
    }

    /**
     * @return Collection<int, UserVerification>
     */
    public function getVerificationCodes(): Collection
    {
        return $this->verificationCodes;
    }

    public function addVerificationCode(UserVerification $verificationCode): static
    {
        if (!$this->verificationCodes->contains($verificationCode)) {
            $this->verificationCodes->add($verificationCode);
            $verificationCode->setUser($this);
        }

        return $this;
    }

    public function removeVerificationCode(UserVerification $verificationCode): static
    {
        if ($this->verificationCodes->removeElement($verificationCode)) {
            if ($verificationCode->getUser() === $this) {
                $verificationCode->setUser(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Track>
     */
    public function getTracks(): Collection
    {
        return $this->tracks;
    }

    public function addTrack(Track $track): static
    {
        if (!$this->tracks->contains($track)) {
            $this->tracks->add($track);
            $track->setArtist($this);
        }

        return $this;
    }

    public function removeTrack(Track $track): static
    {
        if ($this->tracks->removeElement($track)) {
            if ($track->getArtist() === $this) {
                $track->setArtist(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Favorite>
     */
    public function getFavorites(): Collection
    {
        return $this->favorites;
    }

    public function addFavorite(Favorite $favorite): static
    {
        if (!$this->favorites->contains($favorite)) {
            $this->favorites->add($favorite);
            $favorite->setUser($this);
        }

        return $this;
    }

    public function removeFavorite(Favorite $favorite): static
    {
        if ($this->favorites->removeElement($favorite) && $favorite->getUser() === $this) {
            $favorite->setUser(null);
        }

        return $this;
    }

    public function isTrackFavorite(?int $trackId): bool
    {
        if ($trackId === null) {
            return false;
        }

        foreach ($this->favorites as $favorite) {
            if ($favorite->getTrack()?->getId() === $trackId) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return Collection<int, TrackComment>
     */
    public function getTrackComments(): Collection
    {
        return $this->trackComments;
    }

    public function addTrackComment(TrackComment $comment): static
    {
        if (!$this->trackComments->contains($comment)) {
            $this->trackComments->add($comment);
            $comment->setAuthor($this);
        }

        return $this;
    }

    /**
     * @return Collection<int, ArtistSubscription>
     */
    public function getArtistSubscriptions(): Collection
    {
        return $this->artistSubscriptions;
    }

    public function addArtistSubscription(ArtistSubscription $subscription): static
    {
        if (!$this->artistSubscriptions->contains($subscription)) {
            $this->artistSubscriptions->add($subscription);
            $subscription->setListener($this);
        }

        return $this;
    }

    public function removeArtistSubscription(ArtistSubscription $subscription): static
    {
        if ($this->artistSubscriptions->removeElement($subscription) && $subscription->getListener() === $this) {
            $subscription->setListener(null);
        }

        return $this;
    }

    /**
     * @return Collection<int, ArtistSubscription>
     */
    public function getSubscribers(): Collection
    {
        return $this->subscribers;
    }

    public function isSubscribedToArtist(?int $artistId): bool
    {
        if ($artistId === null) {
            return false;
        }

        foreach ($this->artistSubscriptions as $subscription) {
            if ($subscription->getArtist()?->getId() === $artistId) {
                return true;
            }
        }

        return false;
    }

    /** @return Collection<int, Playlist> */
    public function getPlaylists(): Collection
    {
        return $this->playlists;
    }

    public function addPlaylist(Playlist $playlist): static
    {
        if (!$this->playlists->contains($playlist)) {
            $this->playlists->add($playlist);
            $playlist->setOwner($this);
        }

        return $this;
    }

    /**
     * A visual identifier that represents this user.
     *
     * @see UserInterface
     */
    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    /**
     * @see UserInterface
     */
    public function getRoles(): array
    {
        $roles = $this->roles;
        // guarantee every user at least has ROLE_USER
        $roles[] = 'ROLE_USER';

        return array_unique($roles);
    }

    /**
     * @param list<string> $roles
     */
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        return $this;
    }

    /**
     * @see PasswordAuthenticatedUserInterface
     */
    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    /**
     * Ensure the session doesn't contain actual password hashes by CRC32C-hashing them, as supported since Symfony 7.3.
     */
    public function __serialize(): array
    {
        $data = (array) $this;
        $data["\0" . self::class . "\0password"] = hash('crc32c', $this->password);
        
        return $data;
    }
}
