<?php

namespace App\Domain\Shared\Enums;

enum InvoiceStatus: string
{
    case DRAFT = 'draft';
    case ISSUED = 'issued';
    case PAID = 'paid';
    case VOID = 'void';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draft',
            self::ISSUED => 'Issued',
            self::PAID => 'Paid',
            self::VOID => 'Void',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::DRAFT => 'gray',
            self::ISSUED => 'blue',
            self::PAID => 'green',
            self::VOID => 'red',
        };
    }

    public function chipStyles(): array
    {
        return match ($this) {
            self::DRAFT => [
                'bg' => 'bg-gray-100',
                'text' => 'text-gray-800',
                'dot' => 'bg-gray-400',
            ],
            self::ISSUED => [
                'bg' => 'bg-blue-100',
                'text' => 'text-blue-800',
                'dot' => 'bg-blue-400',
            ],
            self::PAID => [
                'bg' => 'bg-green-100',
                'text' => 'text-green-800',
                'dot' => 'bg-green-400',
            ],
            self::VOID => [
                'bg' => 'bg-red-100',
                'text' => 'text-red-800',
                'dot' => 'bg-red-400',
            ],
        };
    }

    public function isDraft(): bool
    {
        return $this === self::DRAFT;
    }

    public function isIssued(): bool
    {
        return $this === self::ISSUED;
    }

    public function isPaid(): bool
    {
        return $this === self::PAID;
    }

    public function isVoid(): bool
    {
        return $this === self::VOID;
    }

    public function isEditable(): bool
    {
        return $this === self::DRAFT;
    }
}
