<?php

namespace App\Enums;

enum Role: string
{
    case Borrower = 'borrower';
    case Custodian = 'custodian';
    case Admin = 'admin';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
