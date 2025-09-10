<?php

namespace App\Enums;

enum PostStatus: string
{
    case DRAFT = 'draft';           // черновик
    case PENDING = 'pending';        // На модерации
    case ACTIVE = 'active';         // Опубликован
    case INACTIVE = 'inactive';     // Снят с публикации
    case REJECTED = 'rejected';     // Отклонен модератором
    case ARCHIVED = 'archived';     // Архивирован

    /**
     * Get all possible values
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Check if status is active (published)
     */
    public function isActive(): bool
    {
        return $this === self::ACTIVE;
    }

    /**
     * Check if status allows editing
     */
    public function isEditable(): bool
    {
        return in_array($this, [self::DRAFT, self::REJECTED]);
    }

    /**
     * Check if status is awaiting moderation
     */
    public function isPending(): bool
    {
        return $this === self::PENDING;
    }

    /**
     * Get human-readable label
     */
    public function label(): string
    {
        return match($this) {
            self::DRAFT => 'Draft',
            self::PENDING => 'Pending Moderation',
            self::ACTIVE => 'Published',
            self::INACTIVE => 'Inactive',
            self::REJECTED => 'Rejected',
            self::ARCHIVED => 'Archived',
        };
    }

    /**
     * Get statuses that should be visible to public
     */
    public static function publicStatuses(): array
    {
        return [self::ACTIVE];
    }

    /**
     * Get statuses for moderation queue
     */
    public static function moderationStatuses(): array
    {
        return [self::PENDING];
    }

    /**
     * Get color
     */
    public function color(): string
    {
        return match($this) {
            self::DRAFT => 'gray',
            self::PENDING => 'yellow',
            self::ACTIVE => 'green',
            self::INACTIVE => 'orange',
            self::REJECTED => 'red',
            self::ARCHIVED => 'gray',
        };
    }
}
