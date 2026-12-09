<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Порушення бізнес-правил бронювання. Повідомлення показується користувачу.
 */
class BookingException extends RuntimeException {}
