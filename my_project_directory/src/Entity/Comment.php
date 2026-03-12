<?php

namespace App\Entity;

class Comment
{
    private bool $isApproved;
    private int $likes;
    private string $text;
    private string $author;

    public function __construct(string $author, string $text, int $likes = 0, bool $isApproved = false)
    {
        $this->author = $author;
        $this->text = $text;
        $this->likes = $likes;
        $this->isApproved = $isApproved;
    }

    public function isApproved(): bool
    {
        return $this->isApproved;
    }

    public function setApproved(bool $isApproved): self
    {
        $this->isApproved = $isApproved;
        return $this;
    }

    public function getLikes(): int
    {
        return $this->likes;
    }

    public function setLikes(int $likes): self
    {
        $this->likes = $likes;
        return $this;
    }

    public function addLikes(int $count = 1): self
    {
        $this->likes += $count;
        return $this;
    }

    public function getText(): string
    {
        return $this->text;
    }

    public function getAuthor(): string
    {
        return $this->author;
    }

    public function hasLikesMoreThan(int $threshold): bool
    {
        return $this->likes > $threshold;
    }

    public function isApprovedAndHasLikesMoreThan(int $threshold): bool
    {
        return $this->isApproved && $this->hasLikesMoreThan($threshold);
    }

    public function __toString(): string
    {
        $status = $this->isApproved ? 'Одобрен' : 'Не одобрен';
        return sprintf(
            "[%s] %s: %s (лайков: %d) %s",
            $status,
            $this->author,
            substr($this->text, 0, 30) . (strlen($this->text) > 30 ? '...' : ''),
            $this->likes,
            $this->hasLikesMoreThan(100) ? 'Вирусный!' : ''
        );
    }
}