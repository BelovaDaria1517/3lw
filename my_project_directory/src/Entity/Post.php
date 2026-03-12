<?php

namespace App\Entity;

use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;

class Post
{
    private string $title;
    private string $content;
    private Collection $comments;
    private \DateTime $createdAt;

    public function __construct(string $title, string $content)
    {
        $this->title = $title;
        $this->content = $content;
        $this->comments = new ArrayCollection();
        $this->createdAt = new \DateTime();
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

    public function getContent(): string
    {
        return $this->content;
    }

    public function setContent(string $content): self
    {
        $this->content = $content;
        return $this;
    }

    public function getComments(): Collection
    {
        return $this->comments;
    }

    public function addComment(Comment $comment): self
    {
        if (!$this->comments->contains($comment)) {
            $this->comments[] = $comment;
        }
        return $this;
    }

    public function removeComment(Comment $comment): self
    {
        $this->comments->removeElement($comment);
        return $this;
    }

    public function getCreatedAt(): \DateTime
    {
        return $this->createdAt;
    }

    public function hasCommentWithLikesOver100(): bool
    {
        foreach ($this->comments as $comment) {
            if ($comment->getLikes() > 100) {
                return true;
            }
        }
        return false;
    }

    public function hasApprovedCommentWithLikesOver100(): bool
    {
        foreach ($this->comments as $comment) {
            if ($comment->isApproved() && $comment->getLikes() > 100) {
                return true;
            }
        }
        return false;
    }

    public function getViralComments(): array
    {
        $viralComments = [];
        foreach ($this->comments as $comment) {
            if ($comment->getLikes() > 100) {
                $viralComments[] = $comment;
            }
        }
        return $viralComments;
    }

    public function getCommentsStats(): array
    {
        $total = $this->comments->count();
        $approved = 0;
        $viral = 0;
        $approvedViral = 0;

        foreach ($this->comments as $comment) {
            if ($comment->isApproved()) {
                $approved++;
            }
            if ($comment->getLikes() > 100) {
                $viral++;
                if ($comment->isApproved()) {
                    $approvedViral++;
                }
            }
        }

        return [
            'total' => $total,
            'approved' => $approved,
            'viral' => $viral,
            'approved_viral' => $approvedViral,
            'has_viral' => $viral > 0,
            'has_approved_viral' => $approvedViral > 0
        ];
    }

    public function __toString(): string
    {
        $stats = $this->getCommentsStats();
        return sprintf(
            "Пост: %s\nКомментариев: %d | Одобрено: %d | Вирусных: %d | Одобренных вирусных: %d\n",
            $this->title,
            $stats['total'],
            $stats['approved'],
            $stats['viral'],
            $stats['approved_viral']
        );
    }
}