<?php

namespace App\Entity;

use App\Repository\TrackRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\HttpFoundation\File\File;
use Vich\UploaderBundle\Mapping\Attribute as Vich;

#[ORM\Entity(repositoryClass: TrackRepository::class)]
#[Vich\Uploadable]
class Track
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'tracks')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $artist = null;

    #[ORM\Column(length: 255)]
    private ?string $title = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $genre = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $playlist = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $language = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $duration = null;

    #[ORM\Column(type: 'integer', options: ['default' => 0])]
    private int $listenCount = 0;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $audioFileName = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $coverImageName = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    #[Vich\UploadableField(mapping: 'tracks_audio', fileNameProperty: 'audioFileName')]
    private ?File $audioFile = null;

    #[Vich\UploadableField(mapping: 'tracks_cover', fileNameProperty: 'coverImageName')]
    private ?File $coverImage = null;

    /**
     * @var Collection<int, Favorite>
     */
    #[ORM\OneToMany(mappedBy: 'track', targetEntity: Favorite::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $favorites;

    /**
     * @var Collection<int, TrackComment>
     */
    #[ORM\OneToMany(mappedBy: 'track', targetEntity: TrackComment::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $comments;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->favorites = new ArrayCollection();
        $this->comments = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getArtist(): ?User
    {
        return $this->artist;
    }

    public function setArtist(?User $artist): static
    {
        $this->artist = $artist;

        return $this;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function getGenre(): ?string
    {
        return $this->genre;
    }

    public function setGenre(?string $genre): static
    {
        $this->genre = $genre !== null ? trim($genre) : null;

        return $this;
    }

    public function getPlaylist(): ?string
    {
        return $this->playlist;
    }

    public function setPlaylist(?string $playlist): static
    {
        $this->playlist = $playlist !== null ? trim($playlist) : null;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description !== null ? trim($description) : null;

        return $this;
    }

    public function getLanguage(): ?string
    {
        return $this->language;
    }

    public function setLanguage(?string $language): static
    {
        $this->language = $language !== null ? trim($language) : null;

        return $this;
    }

    public function getDuration(): ?int
    {
        return $this->duration;
    }

    public function setDuration(?int $duration): static
    {
        $this->duration = $duration;

        return $this;
    }

    public function getDurationLabel(): string
    {
        if (null === $this->duration || $this->duration < 0) {
            return '0:00';
        }

        $minutes = intdiv($this->duration, 60);
        $seconds = $this->duration % 60;

        return sprintf('%d:%02d', $minutes, $seconds);
    }

    public function getEffectiveAudioFileName(): ?string
    {
        return $this->resolveEffectiveUploadName($this->audioFileName, 'tracks/audio');
    }

    public function getEffectiveCoverImageName(): ?string
    {
        return $this->resolveEffectiveUploadName($this->coverImageName, 'tracks/covers');
    }

    private function resolveEffectiveUploadName(?string $fileName, string $directory): ?string
    {
        $basePath = __DIR__ . '/../../public/uploads/' . $directory;

        if ($fileName !== null && trim((string) $fileName) !== '') {
            $currentPath = $basePath . '/' . $fileName;
            if (is_file($currentPath)) {
                return $fileName;
            }

            return null;
        }

        if (!is_dir($basePath)) {
            return null;
        }

        $title = trim((string) ($this->title ?? ''));
        if ($title === '') {
            return null;
        }

        $slug = strtolower((string) preg_replace('/[^a-z0-9]+/i', '-', $title));
        $slug = trim((string) preg_replace('/-+/', '-', $slug), '-');

        if ($slug === '') {
            return null;
        }

        $files = scandir($basePath);
        if ($files === false) {
            return null;
        }

        sort($files, SORT_STRING);
        foreach ($files as $candidate) {
            if ($candidate === '.' || $candidate === '..' || !is_file($basePath . '/' . $candidate)) {
                continue;
            }

            $candidateSlug = strtolower((string) preg_replace('/[^a-z0-9]+/i', '-', pathinfo($candidate, PATHINFO_FILENAME)));
            $candidateSlug = trim((string) preg_replace('/-+/', '-', $candidateSlug), '-');

            if ($candidateSlug !== '' && (
                $candidateSlug === $slug
                || str_contains($candidateSlug, $slug)
                || str_contains($slug, $candidateSlug)
            )) {
                return $candidate;
            }
        }

        return null;
    }

    public function getAudioFileName(): ?string
    {
        return $this->audioFileName;
    }

    public function setAudioFileName(?string $audioFileName): static
    {
        $this->audioFileName = $audioFileName;

        return $this;
    }

    public function getCoverImageName(): ?string
    {
        return $this->coverImageName;
    }

    public function setCoverImageName(?string $coverImageName): static
    {
        $this->coverImageName = $coverImageName;

        return $this;
    }

    public function getListenCountLabel(): string
    {
        if ($this->listenCount < 1000) {
            return sprintf('%d Écoute%s', $this->listenCount, 1 === $this->listenCount ? '' : 's');
        }

        $count = $this->listenCount / 1000;

        return rtrim(rtrim(number_format($count, 1, '.', ''), '0'), '.') . 'K Écoutes';
    }

    public function getListenCount(): int
    {
        return $this->listenCount;
    }

    public function incrementListenCount(): static
    {
        ++$this->listenCount;

        return $this;
    }

    public function decrementListenCount(): static
    {
        $this->listenCount = max(0, $this->listenCount - 1);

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

    public function getAudioFile(): ?File
    {
        return $this->audioFile;
    }

    public function setAudioFile(?File $audioFile): static
    {
        $this->audioFile = $audioFile;

        if ($audioFile) {
            $this->updatedAt = new \DateTimeImmutable();
        }

        return $this;
    }

    public function getCoverImage(): ?File
    {
        return $this->coverImage;
    }

    public function setCoverImage(?File $coverImage): static
    {
        $this->coverImage = $coverImage;

        if ($coverImage) {
            $this->updatedAt = new \DateTimeImmutable();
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

    public function getFavoriteCount(): int
    {
        return $this->favorites->count();
    }

    public function addFavorite(Favorite $favorite): static
    {
        if (!$this->favorites->contains($favorite)) {
            $this->favorites->add($favorite);
            $favorite->setTrack($this);
        }

        return $this;
    }

    public function removeFavorite(Favorite $favorite): static
    {
        if ($this->favorites->removeElement($favorite) && $favorite->getTrack() === $this) {
            $favorite->setTrack(null);
        }

        return $this;
    }

    /**
     * @return Collection<int, TrackComment>
     */
    public function getComments(): Collection
    {
        return $this->comments;
    }

    public function addComment(TrackComment $comment): static
    {
        if (!$this->comments->contains($comment)) {
            $this->comments->add($comment);
            $comment->setTrack($this);
        }

        return $this;
    }
}
