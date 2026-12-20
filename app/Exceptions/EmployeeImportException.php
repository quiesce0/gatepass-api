<?php

namespace App\Exceptions;

use RuntimeException;

class EmployeeImportException extends RuntimeException
{
    /** @param list<string> $issues */
    public function __construct(public readonly array $issues)
    {
        parent::__construct('Impor karyawan dibatalkan.');
    }
}
