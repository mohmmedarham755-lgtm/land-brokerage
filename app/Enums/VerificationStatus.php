<?php

namespace App\Enums;

enum VerificationStatus: string
{
    case Pending = 'pending';
    case Verified = 'verified';
    case Rejected = 'rejected';

    /**
     * Get the valid next verification statuses allowed from the current status.
     *
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Verified, self::Rejected],
            self::Verified, self::Rejected => [],
        };
    }

    /**
     * Determine whether transitioning to the given verification status is allowed.
     */
    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    /**
     * Determine whether this verification status is terminal and cannot be modified further.
     */
    public function isTerminal(): bool
    {
        return $this->allowedTransitions() === [];
    }
}
