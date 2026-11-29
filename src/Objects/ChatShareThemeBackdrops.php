<?php

declare(strict_types=1);

namespace Haikiri\TeleBrown\Objects;

use Haikiri\TeleBrown\ResponseWrapper;

class ChatShareThemeBackdrops extends ResponseWrapper
{

	/**
	 * Получаем доступные фоны для темы экрана отправки ссылки на чат.
	 *
	 * @return array[] Список ChatShareThemeBackdrop с идентификатором, названием и цветами.
	 * @see https://core.telegram.org/bots/api#chatsharethemebackdrops
	 */
	public function getBackdrops(): array
	{
		return $this->getData("backdrops", []);
	}

}
