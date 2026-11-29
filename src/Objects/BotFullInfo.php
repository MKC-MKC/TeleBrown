<?php

declare(strict_types=1);

namespace Haikiri\TeleBrown\Objects;

class BotFullInfo extends User
{

	/**
	 * Получаем все активные имена пользователя бота.
	 *
	 * @return string[] Имена без @, например ["example_bot"], или пустой список.
	 * @see https://core.telegram.org/bots/api#botfullinfo
	 */
	public function getActiveUsernames(): array
	{
		return $this->getData("active_usernames", []);
	}

	/**
	 * Получаем подсказку, показанную после имени бота при вводе inline-запроса.
	 *
	 * @return string|null Подсказка, например "Поиск", или null для стандартного текста.
	 * @see https://core.telegram.org/bots/api#botfullinfo
	 */
	public function getInlineQueryPlaceholder(): string|null
	{
		return $this->getData("inline_query_placeholder");
	}

	/**
	 * Проверяем, запрашивает ли бот геопозицию пользователя для каждого inline-запроса.
	 *
	 * @return bool true, если бот запрашивает геопозицию.
	 * @see https://core.telegram.org/bots/api#botfullinfo
	 */
	public function needsInlineQueryLocation(): bool
	{
		return (bool)$this->getData("needs_inline_query_location", false);
	}

	/**
	 * Проверяем, показаны ли темы личного чата с ботом в боковой панели.
	 *
	 * @return bool true, если боковая панель тем включена.
	 * @see https://core.telegram.org/bots/api#botfullinfo
	 */
	public function hasTopicSidebar(): bool
	{
		return (bool)$this->getData("has_topic_sidebar", false);
	}

}
