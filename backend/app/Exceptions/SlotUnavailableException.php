<?php

namespace App\Exceptions;

use Exception;

class SlotUnavailableException extends Exception
{
    public function __construct(string $message = 'Выбранный слот недоступен для записи.')
    {
        parent::__construct($message);
    }
}
