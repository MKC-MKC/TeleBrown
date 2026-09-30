<?php

declare(strict_types=1);

namespace Haikiri\TeleBrown\Objects;

use Haikiri\TeleBrown\ResponseWrapper;
use UnexpectedValueException;

class ResponseParameters extends ResponseWrapper
{

	public function __construct(array $response)
	{
		# Проверяем типы полей, от которых зависит повторный запрос.
		foreach (["retry_after", "migrate_to_chat_id"] as $field) {
			if (array_key_exists($field, $response) && !is_int($response[$field])) {
				throw new UnexpectedValueException("Invalid Telegram response parameter: " . $field);
			}
		}

		parent::__construct($response);
	}

	/**
	 * Получаем задержку перед повторной отправкой запроса после ограничения частоты.
	 *
	 * @return int|null Например, 30 секунд из parameters.retry_after.
	 * @see https://core.telegram.org/bots/api#responseparameters
	 */
	public function getRetryAfter(): ?int
	{
		return $this->getData("retry_after");
	}

	/**
	 * Получаем идентификатор супергруппы, в которую был преобразован исходный чат.
	 *
	 * @return int|null Например, -1001234567890 из parameters.migrate_to_chat_id.
	 * @see https://core.telegram.org/bots/api#responseparameters
	 */
	public function getMigrateToChatId(): ?int
	{
		return $this->getData("migrate_to_chat_id");
	}

}
