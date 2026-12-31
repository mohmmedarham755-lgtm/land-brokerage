<?php

namespace App\Enums;

enum RequestStatus: string
{
    case New = 'new';
    case Reviewing = 'reviewing';
    case Matched = 'matched';
    case Closed = 'closed';
    case Rejected = 'rejected';

    /**
     * Get the valid next statuses allowed from the current status.
     *
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::New => [self::Reviewing, self::Matched, self::Closed, self::Rejected],
            self::Reviewing => [self::Matched, self::Closed, self::Rejected],
            self::Matched => [self::Closed, self::Rejected],
            self::Closed, self::Rejected => [],
        };
    }

    /**
     * Determine whether transitioning to the given target status is allowed.
     */
    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    /**
     * Determine whether this status is terminal and cannot be modified further.
     */
    public function isTerminal(): bool
    {
        return $this->allowedTransitions() === [];
    }
}
