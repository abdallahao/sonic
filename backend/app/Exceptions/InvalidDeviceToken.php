<?php

namespace App\Exceptions;

// Only permanent provider rejections qualify. Transient failures must be retried.
final class InvalidDeviceToken extends \RuntimeException {}
