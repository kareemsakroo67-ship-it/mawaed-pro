<?php

namespace App\Exceptions;

use Exception;

class SlotUnavailableException extends Exception
{
    protected $message = 'The requested time is no longer available.';
}
