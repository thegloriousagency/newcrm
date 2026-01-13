<?php

namespace App\Domain\Shared\Enums;

enum ProjectStatus: string
{
    case NOT_STARTED = 'not_started';
    case PLANNING = 'planning';
    case AWAITING_KICKOFF = 'awaiting_kickoff';
    case IN_PROGRESS = 'in_progress';
    case IN_REVIEW = 'in_review';
    case COMPLETED = 'completed';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::NOT_STARTED => 'Not Started',
            self::PLANNING => 'Planning',
            self::AWAITING_KICKOFF => 'Awaiting Kick Off',
            self::IN_PROGRESS => 'In Progress',
            self::IN_REVIEW => 'In Review',
            self::COMPLETED => 'Completed',
            self::CANCELLED => 'Cancelled',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::NOT_STARTED => 'blue',
            self::PLANNING => 'orange',
            self::AWAITING_KICKOFF => 'green',
            self::IN_PROGRESS => 'purple',
            self::IN_REVIEW => 'amber',
            self::COMPLETED => 'gray',
            self::CANCELLED => 'red',
        };
    }

    public function chipStyles(): array
    {
        return match ($this) {
            self::NOT_STARTED => [
                'bg' => 'bg-blue-50',
                'text' => 'text-blue-800',
                'dot' => 'bg-blue-500',
            ],
            self::PLANNING => [
                'bg' => 'bg-orange-50',
                'text' => 'text-orange-800',
                'dot' => 'bg-orange-500',
            ],
            self::AWAITING_KICKOFF => [
                'bg' => 'bg-green-50',
                'text' => 'text-green-800',
                'dot' => 'bg-green-500',
            ],
            self::IN_PROGRESS => [
                'bg' => 'bg-purple-100',
                'text' => 'text-purple-800',
                'dot' => 'bg-purple-600',
            ],
            self::IN_REVIEW => [
                'bg' => 'bg-amber-50',
                'text' => 'text-amber-900',
                'dot' => 'bg-amber-700',
            ],
            self::COMPLETED => [
                'bg' => 'bg-gray-100',
                'text' => 'text-gray-700',
                'dot' => 'bg-gray-400',
            ],
            self::CANCELLED => [
                'bg' => 'bg-red-50',
                'text' => 'text-red-700',
                'dot' => 'bg-red-500',
            ],
        };
    }
}
