<?php

namespace Haikiri\TeleBrown\Exceptions;

use Haikiri\TeleBrown\Objects\ResponseParameters;
use LogicException;
use Throwable;

class TelegramMainException extends LogicException
{

	public function __construct(string $message = "Unknown error", int $code = -1, ?Throwable $previous = null, private readonly ?ResponseParameters $parameters = null)
	{
		parent::__construct($message, $code, $previous);
	}

	/**
	 * Получаем сведения API, необходимые для повторного запроса или смены чата.
	 *
	 * @return ResponseParameters|null Например, retry_after после ответа 429.
	 */
	public function getParameters(): ?ResponseParameters
	{
		return $this->parameters;
	}

}
