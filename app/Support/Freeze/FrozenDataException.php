<?php

namespace App\Support\Freeze;

use RuntimeException;

/** Thrown when frozen report card data is changed from a command or a queue, where there is no page to send the person back to */
class FrozenDataException extends RuntimeException
{
}