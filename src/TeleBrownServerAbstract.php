<?php /** @noinspection PhpUnused */

namespace Haikiri\TeleBrown;

use Haikiri\TeleBrown\Exceptions\TelegramMainException;

abstract class TeleBrownServerAbstract
{

	use Methods\StickerSets;
	use Methods\Stickers;
	use Methods\BusinessAccounts;
	use Methods\BotSettings;
	use Methods\ManagedBots;
	use Methods\ForumTopics;
	use Methods\MessageEditing;
	use Methods\LiveLocations;
	use Methods\InlineQueries;
	use Methods\BotSession;
	use Methods\RichMessages;
	use Methods\EphemeralMessages;
	use Methods\MessageReactions;
	use Methods\Polls;
	use Methods\MediaGroups;
	use Methods\ProfilePhotos;
	use Methods\MediaSending;
	use Methods\MessageContent;
	use Methods\MessageCopies;
	use Methods\UserProfiles;
	use Methods\ChatSettings;
	use Methods\ChatInvites;
	use Methods\ChatInformation;

	# Brown
	protected static bool $debug;
	protected string $url = "https://api.telegram.org";
	protected string $token = "";
	protected int|null $connectTimeout = 120;

	public function __construct(string $url, string $token, protected string|null $proxy = null, $debug = false)
	{
		$this->url = $url !== "" ? $url : $this->url;
		$this->token = $token;
		self::$debug = filter_var($debug, FILTER_VALIDATE_BOOLEAN);
	}

	public function getConnectTimeout(): ?int
	{
		return $this->connectTimeout;
	}

	/**
	 * Тайм-аут общего соединения.
	 * @param int|null $connectTimeout
	 * @return void
	 */
	public function setConnectTimeout(int|null $connectTimeout): void
	{
		$this->connectTimeout = $connectTimeout;
	}

	/**
	 * Используй метод для получения URL-адреса API.
	 *
	 * @return string
	 */
	public function getUrl(): string
	{
		return $this->url;
	}

	/**
	 * Используй метод для установки URL-адреса API. Если не указать, используется основной сервер по умолчанию.
	 *
	 * @param string $url
	 * @return void
	 */
	public function setUrl(string $url): void
	{
		$this->url = $url;
	}

	/**
	 * Используй метод для получения ID твоего бота.
	 *
	 * @return string
	 */
	public function getBotId(): string
	{
		return strtok(string: $this->getToken(), token: ":") ?: "";
	}

	/**
	 * Используй метод для получения токена.
	 *
	 * @return string
	 */
	public function getToken(): string
	{
		return $this->token;
	}

	/**
	 * Используй метод для записи токена.
	 *
	 * @param string $token
	 * @return void
	 */
	public function setToken(string $token): void
	{
		$this->token = $token;
	}

	/**
	 * Используйте этот метод, чтобы получать входящие обновления с помощью долгого опроса (wiki). Возвращает массив объектов Update.
	 * Use this method to receive incoming updates using long polling (wiki). Returns an Array of Update objects.
	 *
	 * @param int|string|null $offset
	 * @param int|null $limit
	 * @param int|null $timeout
	 * @param Enums\UpdateEnum[]|null $allowedUpdates
	 * @return Objects\Update[]
	 * @throws TelegramMainException
	 * @see https://core.telegram.org/bots/api#getupdates
	 */
	public function getUpdates(
		int|string|null $offset = null,
		int|null        $limit = null,
		int|null        $timeout = null,
		array|null      $allowedUpdates = null,
	): array
	{
		$response = $this->sendRequest(
			method: __FUNCTION__,
			params: [
				"offset" => $offset,
				"limit" => $limit,
				"timeout" => $timeout,
				"allowed_updates" => $allowedUpdates === null ? null : array_map(static fn($u) => $u->value, $allowedUpdates),
			]
		);

		return array_map(static fn(array $item): Objects\Update => new Objects\Update($item), $response->getData());
	}

	/**
	 * Простой метод для тестирования токена аутентификации вашего бота.
	 * Не требует параметров. Возвращает полную информацию о боте в виде объекта BotFullInfo.
	 *
	 * A simple method for testing your bot's authentication token.
	 * Requires no parameters. Returns full information about the bot in form of a BotFullInfo object.
	 *
	 * @return Objects\BotFullInfo
	 * @throws TelegramMainException
	 * @see https://core.telegram.org/bots/api#getme
	 */
	public function getMe(): Objects\User
	{
		return new Objects\BotFullInfo(
			$this->sendRequest(method: __FUNCTION__)->getData()
		);
	}

	/**
	 * Используйте этот метод, чтобы получить основную информацию о файле и подготовить его к загрузке.
	 *
	 * @param string $fileId
	 * @return Objects\File
	 * @throws TelegramMainException
	 * @see https://core.telegram.org/bots/api#getfile
	 */
	public function getFile(string $fileId): Objects\File
	{
		return new Objects\File(
			$this->sendRequest(
				method: __FUNCTION__,
				params: ["file_id" => $fileId],
			)->getData()
		);
	}

	/**
	 * Используйте этот метод, чтобы установить URL-адрес webhook для вашего бота.
	 * Всякий раз, когда бот получает обновление, он отправляет его на указанный URL-адрес в виде POST-запроса с JSON-объектом Update в теле.
	 * В случае неудачного запроса (HTTP-код ответа, отличный от 2XY), мы повторим запрос и сдадимся после разумного количества попыток.
	 * Если вы хотите убедиться, что webhook был установлен вами, вы можете указать секретные данные в параметре secret_token.
	 * Если указано, запрос будет содержать заголовок "X-Telegram-Bot-Api-Secret-Token" с секретным token в качестве содержимого.
	 *
	 * Use this method to specify a URL and receive incoming updates via an outgoing webhook.
	 * Whenever there is an update for the bot, we will send an HTTPS POST request to the specified URL, containing a JSON-serialized Update.
	 * In case of an unsuccessful request (a request with response HTTP status code different from 2XY), we will repeat the request and give up after a reasonable amount of attempts.
	 * If you'd like to make sure that the webhook was set by you, you can specify secret data in the parameter secret_token.
	 * If specified, the request will contain a header “X-Telegram-Bot-Api-Secret-Token” with the secret token as content.
	 *
	 * Notes
	 * 1. You will not be able to receive updates using getUpdates for as long as an outgoing webhook is set up.
	 * 2. To use a self-signed certificate, you need to upload your public key certificate using certificate parameter. Please upload as InputFile, sending a String will not work.
	 * 3. Ports currently supported for webhooks: 443, 80, 88, 8443.
	 *
	 * If you're having any trouble setting up webhooks, please check out this amazing guide to webhooks.
	 * @throws TelegramMainException
	 * @see https://core.telegram.org/bots/api#setwebhook
	 */
	public function setWebhook(
		string     $url,
		mixed      $certificate = null,
		?string    $ipAddress = null,
		?int       $maxConnections = null,
		array|null $allowedUpdates = null,
		?bool      $dropPendingUpdates = null,
		?string    $secretToken = null
	): bool
	{
		$headers = $certificate === null
			? ["Content-Type" => "application/json"]
			: ["Content-Type" => "multipart/form-data"];

		return $this->sendRequest(
			method: __FUNCTION__,
			params: [
				"url" => $url,
				"certificate" => $certificate,
				"ip_address" => $ipAddress,
				"max_connections" => $maxConnections,
				"allowed_updates" => $allowedUpdates === null ? null : array_map(static fn($u) => $u->value, $allowedUpdates),
				"drop_pending_updates" => $dropPendingUpdates,
				"secret_token" => $secretToken
			],
			headers: $headers,
		)->isSuccess();
	}

	/**
	 * Используйте этот метод, чтобы удалить webhook интеграцию, если вы решите вернуться к getUpdates.
	 * Use this method to remove webhook integration if you decide to switch back to getUpdates.
	 *
	 * @param bool|null $dropPendingUpdates
	 * @return bool
	 * @throws TelegramMainException
	 * @see https://core.telegram.org/bots/api#deletewebhook
	 */
	public function deleteWebhook(bool|null $dropPendingUpdates = null): bool
	{
		return $this->sendRequest(
			method: __FUNCTION__,
			params: [
				"drop_pending_updates" => $dropPendingUpdates,
			],
		)->isSuccess();
	}

	/**
	 * Используйте этот метод, чтобы получить информацию о текущем webhook.
	 * Describes the current status of a webhook.
	 *
	 * @throws TelegramMainException
	 * @see https://core.telegram.org/bots/api#getwebhookinfo
	 */
	public function getWebhookInfo(): Objects\WebhookInfo
	{
		return new Objects\WebhookInfo(
			$this->sendRequest(method: __FUNCTION__)->getData()
		);
	}

	/**
	 * Используйте этот метод, чтобы отправить текстовые сообщения.
	 * Use this method to send text messages.
	 *
	 * @param int|string $chatId
	 * @param string $text
	 * @param string|null $businessConnectionId
	 * @param Enums\ParseModeEnum|null $parseMode
	 * @param int|string|null $messageThreadId
	 * @param array|null $entities
	 * @param Objects\LinkPreviewOptions|null $linkPreviewOptions
	 * @param bool|null $disableNotification
	 * @param bool|null $protectContent
	 * @param bool|null $allowPaidBroadcast
	 * @param string|null $messageEffectId
	 * @param Objects\ReplyParameters|null $replyParameters
	 * @param null|Objects\InlineKeyboardMarkup|Objects\ReplyKeyboardMarkup|Objects\ReplyKeyboardRemove|Objects\ForceReply $replyMarkup
	 * @param int|null $directMessagesTopicId
	 * @param Objects\SuggestedPostParameters|null $suggestedPostParameters
	 * @return Objects\Message
	 * @throws TelegramMainException
	 * @see https://core.telegram.org/bots/api#sendmessage
	 */
	public function sendMessage(
		int|string                       $chatId,
		string                           $text,
		?string                          $businessConnectionId = null,
		?Enums\ParseModeEnum             $parseMode = null,
		int|string|null                  $messageThreadId = null,
		?array                           $entities = null,
		?Objects\LinkPreviewOptions      $linkPreviewOptions = null,
		?bool                            $disableNotification = null,
		?bool                            $protectContent = null,
		?bool                            $allowPaidBroadcast = null,
		?string                          $messageEffectId = null,
		?Objects\ReplyParameters         $replyParameters = null,
		mixed                            $replyMarkup = null,
		?int                             $directMessagesTopicId = null,
		?Objects\SuggestedPostParameters $suggestedPostParameters = null,
	): Objects\Message
	{
		return new Objects\Message(
			$this->sendRequest(
				method: __FUNCTION__,
				params: [
					"chat_id" => $chatId,
					"text" => $text,
					"business_connection_id" => $businessConnectionId,
					"parse_mode" => $parseMode?->value,
					"message_thread_id" => $messageThreadId,
					"direct_messages_topic_id" => $directMessagesTopicId,
					"entities" => $entities,
					"link_preview_options" => $linkPreviewOptions?->getAsArray(),
					"disable_notification" => $disableNotification,
					"protect_content" => $protectContent,
					"allow_paid_broadcast" => $allowPaidBroadcast,
					"message_effect_id" => $messageEffectId,
					"suggested_post_parameters" => $suggestedPostParameters?->getAsArray(),
					"reply_parameters" => $replyParameters?->getAsArray(),
					"reply_markup" => $replyMarkup?->getAsArray(),
				]
			)->getData()
		);
	}

	/**
	 * Используйте этот метод, чтобы транслировать пользователю часть сообщения во время его генерации.
	 * Черновик является временным, поэтому после завершения генерации отправьте полное сообщение через sendMessage.
	 *
	 * Use this method to stream a partial message to a user while the message is being generated.
	 * The draft is temporary, so send the complete message through sendMessage after generation is finished.
	 *
	 * @param int $chatId
	 * @param int $draftId
	 * @param string|null $text
	 * @param int|null $messageThreadId
	 * @param Enums\ParseModeEnum|null $parseMode
	 * @param array|null $entities
	 * @param bool|null $canStop
	 * @param bool|null $keepOnStop
	 * @return bool
	 * @throws TelegramMainException
	 * @see https://core.telegram.org/bots/api#sendmessagedraft
	 */
	public function sendMessageDraft(
		int                  $chatId,
		int                  $draftId,
		?string              $text = null,
		?int                 $messageThreadId = null,
		?Enums\ParseModeEnum $parseMode = null,
		?array               $entities = null,
		?bool                $canStop = null,
		?bool                $keepOnStop = null,
	): bool
	{
		if ($draftId === 0) throw new TelegramMainException("Draft ID must be non-zero");

		return $this->sendRequest(
			method: __FUNCTION__,
			params: [
				"chat_id" => $chatId,
				"message_thread_id" => $messageThreadId,
				"draft_id" => $draftId,
				"text" => $text,
				"parse_mode" => $parseMode?->value,
				"entities" => $entities,
				"can_stop" => $canStop,
				"keep_on_stop" => $keepOnStop,
			],
		)->isSuccess();
	}

	/**
	 * Используйте этот метод, чтобы переслать сообщения любого типа.
	 * Сервисные сообщения и сообщения с защищенным контентом не могут быть пересланы.
	 *
	 * Use this method to forward messages of any kind.
	 * Service messages and messages with protected content can't be forwarded.
	 *
	 * @param int|string $chatId
	 * @param int|string $fromChatId
	 * @param int $messageId
	 * @param int|string|null $messageThreadId
	 * @param int|null $videoStartTimestamp
	 * @param bool|null $disableNotification
	 * @param bool|null $protectContent
	 * @param int|null $directMessagesTopicId
	 * @param Objects\SuggestedPostParameters|null $suggestedPostParameters
	 * @param string|null $messageEffectId
	 * @return Objects\Message
	 * @throws TelegramMainException
	 * @see https://core.telegram.org/bots/api#forwardmessage
	 */
	public function forwardMessage(
		int|string                       $chatId,
		int|string                       $fromChatId,
		int                              $messageId,
		int|string|null                  $messageThreadId = null,
		?int                             $videoStartTimestamp = null,
		?bool                            $disableNotification = null,
		?bool                            $protectContent = null,
		?int                             $directMessagesTopicId = null,
		?Objects\SuggestedPostParameters $suggestedPostParameters = null,
		?string                          $messageEffectId = null,
	): Objects\Message
	{
		return new Objects\Message(
			$this->sendRequest(
				method: __FUNCTION__,
				params: [
					"chat_id" => $chatId,
					"from_chat_id" => $fromChatId,
					"message_id" => $messageId,
					"message_thread_id" => $messageThreadId,
					"direct_messages_topic_id" => $directMessagesTopicId,
					"video_start_timestamp" => $videoStartTimestamp,
					"disable_notification" => $disableNotification,
					"protect_content" => $protectContent,
					"message_effect_id" => $messageEffectId,
					"suggested_post_parameters" => $suggestedPostParameters?->getAsArray(),
				]
			)->getData()
		);
	}

	/**
	 * Используйте этот метод, чтобы переслать несколько сообщений любого типа.
	 * Если некоторые из указанных сообщений не могут быть найдены или пересланы, они будут пропущены.
	 * Сервисные сообщения и сообщения с защищенным контентом не могут быть пересланы.
	 * Группировка альбомов сохраняется для пересланных сообщений.
	 * При успешном выполнении возвращается массив идентификаторов сообщений, которые были отправлены.
	 *
	 * Use this method to forward multiple messages of any kind.
	 * If some of the specified messages can't be found or forwarded, they are skipped.
	 * Service messages and messages with protected content can't be forwarded.
	 * Album grouping is kept for forwarded messages.
	 * On success, an array of MessageId of the sent messages is returned.
	 *
	 * @param int|string $chatId
	 * @param int|string $fromChatId
	 * @param array $messageIds
	 * @param int|string|null $messageThreadId
	 * @param bool|null $disableNotification
	 * @param bool|null $protectContent
	 * @param int|null $directMessagesTopicId
	 * @return Objects\MessageId[]
	 * @throws TelegramMainException
	 * @see https://core.telegram.org/bots/api#forwardmessages
	 */
	public function forwardMessages(
		int|string      $chatId,
		int|string      $fromChatId,
		array           $messageIds,
		int|string|null $messageThreadId = null,
		?bool           $disableNotification = null,
		?bool           $protectContent = null,
		?int            $directMessagesTopicId = null,
	): array
	{
		$response = $this->sendRequest(
			method: __FUNCTION__,
			params: [
				"chat_id" => $chatId,
				"message_thread_id" => $messageThreadId,
				"direct_messages_topic_id" => $directMessagesTopicId,
				"from_chat_id" => $fromChatId,
				"message_ids" => $messageIds,
				"disable_notification" => $disableNotification,
				"protect_content" => $protectContent,
			]
		);

		return array_map(static fn(array $item): Objects\MessageId => new Objects\MessageId($item), $response->getData());
	}

	/**
	 * Используйте этот метод, чтобы отправить фотографии.
	 * При успешном выполнении возвращается объект отправленного сообщения Message.
	 *
	 * @param int|string $chatId
	 * @param mixed $photo file_id, HTTP URL или путь к локальному файлу, например /tmp/photo.jpg.
	 * @param string|null $businessConnectionId
	 * @param int|string|null $messageThreadId
	 * @param int|null $directMessagesTopicId
	 * @param string|null $caption
	 * @param Enums\ParseModeEnum|null $parseMode
	 * @param array|null $captionEntities
	 * @param bool|null $showCaptionAboveMedia
	 * @param bool|null $hasSpoiler
	 * @param bool|null $disableNotification
	 * @param bool|null $protectContent
	 * @param bool|null $allowPaidBroadcast
	 * @param string|null $messageEffectId
	 * @param Objects\SuggestedPostParameters|null $suggestedPostParameters
	 * @param Objects\ReplyParameters|null $replyParameters
	 * @param null|Objects\InlineKeyboardMarkup|Objects\ReplyKeyboardMarkup|Objects\ReplyKeyboardRemove|Objects\ForceReply $replyMarkup
	 * @param Objects\EphemeralMessageParameters|null $ephemeralMessageParameters Параметры сообщения, видимого получателю.
	 * @return Objects\Message
	 * @throws TelegramMainException
	 * @see https://core.telegram.org/bots/api#sendphoto
	 */
	public function sendPhoto(
		int|string                          $chatId,
		mixed                               $photo,
		string|null                         $businessConnectionId = null,
		int|string|null                     $messageThreadId = null,
		int|null                            $directMessagesTopicId = null,
		string|null                         $caption = null,
		Enums\ParseModeEnum|null            $parseMode = null,
		array|null                          $captionEntities = null,
		bool|null                           $showCaptionAboveMedia = null,
		bool|null                           $hasSpoiler = null,
		bool|null                           $disableNotification = null,
		bool|null                           $protectContent = null,
		bool|null                           $allowPaidBroadcast = null,
		string|null                         $messageEffectId = null,
		mixed                               $suggestedPostParameters = null,
		mixed                               $replyParameters = null,
		mixed                               $replyMarkup = null,
		?Objects\EphemeralMessageParameters $ephemeralMessageParameters = null,
	): Objects\Message
	{
		return new Objects\Message(
			$this->sendRequest(
				method: __FUNCTION__,
				params: [
					"chat_id" => $chatId,
					"photo" => $photo,
					"ephemeral_message_parameters" => $ephemeralMessageParameters?->getAsArray(),
					"business_connection_id" => $businessConnectionId,
					"message_thread_id" => $messageThreadId,
					"direct_messages_topic_id" => $directMessagesTopicId,
					"caption" => $caption,
					"parse_mode" => $parseMode?->value,
					"caption_entities" => $captionEntities,
					"show_caption_above_media" => $showCaptionAboveMedia,
					"has_spoiler" => $hasSpoiler,
					"disable_notification" => $disableNotification,
					"protect_content" => $protectContent,
					"allow_paid_broadcast" => $allowPaidBroadcast,
					"message_effect_id" => $messageEffectId,
					"suggested_post_parameters" => $suggestedPostParameters?->getAsArray(),
					"reply_parameters" => $replyParameters?->getAsArray(),
					"reply_markup" => $replyMarkup?->getAsArray(),
				],
				headers: ["Content-Type" => "multipart/form-data"],
			)->getData()
		);
	}

	/**
	 * Используйте этот метод, чтобы отправить общие файлы.
	 * При успешном выполнении возвращается объект отправленного сообщения Message.
	 * Боты могут в настоящее время отправлять файлы любого типа размером до 50 МБ, этот лимит может быть изменен в будущем.
	 *
	 * Use this method to send general files.
	 * On success, the sent Message is returned.
	 * Bots can currently send files of any type of up to 50 MB in size, this limit may be changed in the future.
	 *
	 * @param int|string $chatId
	 * @param mixed $document
	 * @param string|null $businessConnectionId
	 * @param int|string|null $messageThreadId
	 * @param int|null $directMessagesTopicId
	 * @param mixed|null $thumbnail
	 * @param string|null $caption
	 * @param Enums\ParseModeEnum|null $parseMode
	 * @param array|null $captionEntities
	 * @param bool|null $disableContentTypeDetection
	 * @param bool|null $disableNotification
	 * @param bool|null $protectContent
	 * @param bool|null $allowPaidBroadcast
	 * @param string|null $messageEffectId
	 * @param mixed|null $suggestedPostParameters
	 * @param mixed|null $replyParameters
	 * @param mixed|null $replyMarkup
	 * @param Objects\EphemeralMessageParameters|null $ephemeralMessageParameters Параметры эфемерного сообщения.
	 * @return Objects\Message
	 * @throws TelegramMainException
	 * @see https://core.telegram.org/bots/api#senddocument
	 */
	public function sendDocument(
		int|string                          $chatId,
		mixed                               $document,
		?string                             $businessConnectionId = null,
		int|string|null                     $messageThreadId = null,
		?int                                $directMessagesTopicId = null,
		mixed                               $thumbnail = null,
		?string                             $caption = null,
		?Enums\ParseModeEnum                $parseMode = null,
		?array                              $captionEntities = null,
		?bool                               $disableContentTypeDetection = null,
		?bool                               $disableNotification = null,
		?bool                               $protectContent = null,
		?bool                               $allowPaidBroadcast = null,
		?string                             $messageEffectId = null,
		mixed                               $suggestedPostParameters = null,
		mixed                               $replyParameters = null,
		mixed                               $replyMarkup = null,
		?Objects\EphemeralMessageParameters $ephemeralMessageParameters = null,
	): Objects\Message
	{
		return new Objects\Message(
			$this->sendRequest(
				method: __FUNCTION__,
				params: [
					"chat_id" => $chatId,
					"ephemeral_message_parameters" => $ephemeralMessageParameters?->getAsArray(),
					"document" => $document,
					"business_connection_id" => $businessConnectionId,
					"message_thread_id" => $messageThreadId,
					"direct_messages_topic_id" => $directMessagesTopicId,
					"thumbnail" => $thumbnail,
					"caption" => $caption,
					"parse_mode" => $parseMode?->value,
					"caption_entities" => $captionEntities,
					"disable_content_type_detection" => $disableContentTypeDetection,
					"disable_notification" => $disableNotification,
					"protect_content" => $protectContent,
					"allow_paid_broadcast" => $allowPaidBroadcast,
					"message_effect_id" => $messageEffectId,
					"suggested_post_parameters" => $suggestedPostParameters?->getAsArray(),
					"reply_parameters" => $replyParameters?->getAsArray(),
					"reply_markup" => $replyMarkup?->getAsArray(),
				],
				headers: ["Content-Type" => "multipart/form-data"],
			)->getData()
		);
	}

	/**
	 * Используйте этот метод, чтобы отправить видеофайлы, клиенты Telegram поддерживают видео MPEG4 (другие форматы могут быть отправлены как документ).
	 * При успешном выполнении возвращается объект отправленного сообщения Message.
	 * Боты могут в настоящее время отправлять видеофайлы размером до 50 МБ, этот лимит может быть изменен в будущем.
	 *
	 * Use this method to send video files, Telegram clients support MPEG4 videos (other formats may be sent as Document).
	 * On success, the sent Message is returned.
	 * Bots can currently send video files of up to 50 MB in size, this limit may be changed in the future.
	 *
	 * @param int|string $chatId
	 * @param mixed $video file_id, HTTP URL или путь к локальному файлу, например /tmp/video.mp4.
	 * @param string|null $businessConnectionId
	 * @param int|string|null $messageThreadId
	 * @param int|null $directMessagesTopicId
	 * @param int|null $duration
	 * @param int|null $width
	 * @param int|null $height
	 * @param mixed|null $thumbnail
	 * @param mixed|null $cover
	 * @param int|null $startTimestamp
	 * @param string|null $caption
	 * @param Enums\ParseModeEnum|null $parseMode
	 * @param array|null $captionEntities
	 * @param bool|null $showCaptionAboveMedia
	 * @param bool|null $hasSpoiler
	 * @param bool|null $supportsStreaming
	 * @param bool|null $disableNotification
	 * @param bool|null $protectContent
	 * @param bool|null $allowPaidBroadcast
	 * @param string|null $messageEffectId
	 * @param mixed|null $suggestedPostParameters
	 * @param mixed|null $replyParameters
	 * @param mixed|null $replyMarkup
	 * @param Objects\EphemeralMessageParameters|null $ephemeralMessageParameters Параметры сообщения, видимого получателю.
	 * @return Objects\Message
	 * @throws TelegramMainException
	 * @see https://core.telegram.org/bots/api#sendvideo
	 */
	public function sendVideo(
		int|string                          $chatId,
		mixed                               $video,
		?string                             $businessConnectionId = null,
		int|string|null                     $messageThreadId = null,
		?int                                $directMessagesTopicId = null,
		?int                                $duration = null,
		?int                                $width = null,
		?int                                $height = null,
		mixed                               $thumbnail = null,
		mixed                               $cover = null,
		?int                                $startTimestamp = null,
		?string                             $caption = null,
		?Enums\ParseModeEnum                $parseMode = null,
		?array                              $captionEntities = null,
		?bool                               $showCaptionAboveMedia = null,
		?bool                               $hasSpoiler = null,
		?bool                               $supportsStreaming = null,
		?bool                               $disableNotification = null,
		?bool                               $protectContent = null,
		?bool                               $allowPaidBroadcast = null,
		?string                             $messageEffectId = null,
		mixed                               $suggestedPostParameters = null,
		mixed                               $replyParameters = null,
		mixed                               $replyMarkup = null,
		?Objects\EphemeralMessageParameters $ephemeralMessageParameters = null,
	): Objects\Message
	{
		return new Objects\Message(
			$this->sendRequest(
				method: __FUNCTION__,
				params: [
					"chat_id" => $chatId,
					"video" => $video,
					"ephemeral_message_parameters" => $ephemeralMessageParameters?->getAsArray(),
					"business_connection_id" => $businessConnectionId,
					"message_thread_id" => $messageThreadId,
					"direct_messages_topic_id" => $directMessagesTopicId,
					"duration" => $duration,
					"width" => $width,
					"height" => $height,
					"thumbnail" => $thumbnail,
					"cover" => $cover,
					"start_timestamp" => $startTimestamp,
					"caption" => $caption,
					"parse_mode" => $parseMode?->value,
					"caption_entities" => $captionEntities,
					"show_caption_above_media" => $showCaptionAboveMedia,
					"has_spoiler" => $hasSpoiler,
					"supports_streaming" => $supportsStreaming,
					"disable_notification" => $disableNotification,
					"protect_content" => $protectContent,
					"allow_paid_broadcast" => $allowPaidBroadcast,
					"message_effect_id" => $messageEffectId,
					"suggested_post_parameters" => $suggestedPostParameters?->getAsArray(),
					"reply_parameters" => $replyParameters?->getAsArray(),
					"reply_markup" => $replyMarkup?->getAsArray(),
				],
				headers: ["Content-Type" => "multipart/form-data"],
			)->getData()
		);
	}

	/**
	 * Используйте этот метод, чтобы отправить контактные данные.
	 * Use this method to send phone contacts.
	 *
	 * @param int|string $chatId
	 * @param string $phoneNumber
	 * @param string $firstName
	 * @param string|null $lastName
	 * @param string|null $vcard
	 * @param int|string|null $messageThreadId
	 * @param bool|null $disableNotification
	 * @param bool|null $protectContent
	 * @param bool|null $allowPaidBroadcast
	 * @param string|null $messageEffectId
	 * @param Objects\ReplyParameters|null $replyParameters
	 * @param mixed|null $replyMarkup
	 * @param string|null $businessConnectionId
	 * @param int|null $directMessagesTopicId
	 * @param Objects\SuggestedPostParameters|null $suggestedPostParameters
	 * @param Objects\EphemeralMessageParameters|null $ephemeralMessageParameters Параметры эфемерного сообщения.
	 * @return Objects\Message
	 * @throws TelegramMainException
	 * @see https://core.telegram.org/bots/api#sendcontact
	 */
	public function sendContact(
		int|string                          $chatId,
		string                              $phoneNumber,
		string                              $firstName,
		?string                             $lastName = null,
		?string                             $vcard = null,
		int|string|null                     $messageThreadId = null,
		?bool                               $disableNotification = null,
		?bool                               $protectContent = null,
		?bool                               $allowPaidBroadcast = null,
		?string                             $messageEffectId = null,
		?Objects\ReplyParameters            $replyParameters = null,
		mixed                               $replyMarkup = null,
		?string                             $businessConnectionId = null,
		?int                                $directMessagesTopicId = null,
		?Objects\SuggestedPostParameters    $suggestedPostParameters = null,
		?Objects\EphemeralMessageParameters $ephemeralMessageParameters = null,
	): Objects\Message
	{
		return new Objects\Message(
			$this->sendRequest(
				method: __FUNCTION__,
				params: [
					"chat_id" => $chatId,
					"ephemeral_message_parameters" => $ephemeralMessageParameters?->getAsArray(),
					"business_connection_id" => $businessConnectionId,
					"phone_number" => $phoneNumber,
					"first_name" => $firstName,
					"last_name" => $lastName,
					"vcard" => $vcard,
					"message_thread_id" => $messageThreadId,
					"direct_messages_topic_id" => $directMessagesTopicId,
					"disable_notification" => $disableNotification,
					"protect_content" => $protectContent,
					"allow_paid_broadcast" => $allowPaidBroadcast,
					"message_effect_id" => $messageEffectId,
					"suggested_post_parameters" => $suggestedPostParameters?->getAsArray(),
					"reply_parameters" => $replyParameters?->getAsArray(),
					"reply_markup" => $replyMarkup?->getAsArray(),
				]
			)->getData()
		);
	}

	/**
	 * Используйте этот метод, если вам нужно сообщить пользователю, что что-то происходит на стороне бота.
	 * Статус устанавливается на 5 секунд или меньше (когда сообщение приходит от вашего бота, клиенты Telegram очищают его статус печати).
	 * Возвращает True в случае успеха.
	 *
	 * Use this method when you need to tell the user that something is happening on the bot's side.
	 * The status is set for 5 seconds or less (when a message arrives from your bot, Telegram clients clear its typing status).
	 * Returns True on success.
	 *
	 * @param int|string $chatId
	 * @param Enums\ActionEnum $action
	 * @param int|string|null $messageThreadId
	 * @param string|null $businessConnectionId
	 * @return bool
	 * @throws TelegramMainException
	 * @see https://core.telegram.org/bots/api#sendchataction
	 */
	public function sendChatAction(
		int|string       $chatId,
		Enums\ActionEnum $action = Enums\ActionEnum::TYPING,
		int|string|null  $messageThreadId = null,
		?string          $businessConnectionId = null,
	): bool
	{
		return $this->sendRequest(
			method: __FUNCTION__,
			params: [
				"chat_id" => $chatId,
				"action" => $action?->value,
				"message_thread_id" => $messageThreadId,
				"business_connection_id" => $businessConnectionId,
			]
		)->isSuccess();
	}

	/**
	 * Используйте этот метод, чтобы изменить выбранные реакции на сообщение.
	 * На сервисные сообщения некоторых типов не может быть установлена реакция.
	 * Автоматически пересылаемые сообщения из канала в его группу обсуждения имеют те же доступные реакции, что и сообщения в канале.
	 * Боты не могут использовать платные реакции.
	 * Возвращает True в случае успеха.
	 *
	 * Use this method to change the chosen reactions on a message.
	 * Service messages of some types can't be reacted to.
	 * Automatically forwarded messages from a channel to its discussion group have the same available reactions as messages in the channel.
	 * Bots can't use paid reactions.
	 * Returns True on success.
	 *
	 * @param int|string $chatId
	 * @param int $messageId
	 * @param Enums\EmojiEnum|Objects\ReactionTypeCustomEmoji|Enums\EmojiEnum[]|Objects\ReactionTypeCustomEmoji[]|string|string[] $reaction
	 * @param bool|null $isBig
	 * @return bool
	 * @throws TelegramMainException
	 * @see https://core.telegram.org/bots/api#setmessagereaction
	 */
	public function setMessageReaction(
		int|string                                                   $chatId,
		int                                                          $messageId,
		Enums\EmojiEnum|Objects\ReactionTypeCustomEmoji|array|string $reaction = [],
		bool|null                                                    $isBig = null,
	): bool
	{
		$reactions = is_array($reaction) ? $reaction : [$reaction];
		$preparedReactions = array_map(
			static fn(Enums\EmojiEnum|Objects\ReactionTypeCustomEmoji|string $item) => $item instanceof Objects\ReactionTypeCustomEmoji
				? $item->getAsArray()
				: ["type" => "emoji", "emoji" => $item instanceof Enums\EmojiEnum ? $item->value : $item],
			$reactions,
		);

		return $this->sendRequest(
			method: __FUNCTION__,
			params: [
				"chat_id" => $chatId,
				"message_id" => $messageId,
				"reaction" => $preparedReactions,
				"is_big" => $isBig,
			]
		)->isSuccess();
	}

	/**
	 * Неофициальный метод для кика пользователя из чата. Банит пользователя на 30 секунд, чтобы выполнить кик из чата.
	 * Метод не является частью официального API Telegram.
	 *
	 * @param int|string $chatId
	 * @param int $userId
	 * @param bool|null $revokeMessages
	 * @return bool
	 * @throws TelegramMainException
	 * @see self::banChatMember()
	 */
	public function kickChatMember(
		int|string $chatId,
		int        $userId,
		?bool      $revokeMessages = null,
	): bool
	{
		return $this->banChatMember(
			chatId: $chatId,
			userId: $userId,
			untilDate: time() + 30,
			revokeMessages: $revokeMessages
		);
	}

	/**
	 * Используйте этот метод, чтобы запретить пользователю в группе, супергруппе или канале.
	 * В случае супергрупп и каналов пользователь не сможет вернуться в чат самостоятельно, используя приглашения, и т.д., если его не разблокировать сначала.
	 * Бот должен быть администратором в чате, чтобы это работало, и должен иметь соответствующие права администратора.
	 * Возвращает True в случае успеха.
	 *
	 * Use this method to ban a user in a group, a supergroup or a channel.
	 * In the case of supergroups and channels, the user will not be able to return to the chat on their own using invite links, etc., unless unbanned first.
	 * The bot must be an administrator in the chat for this to work and must have the appropriate administrator rights.
	 * Returns True on success.
	 *
	 * @param int|string $chatId
	 * @param int $userId
	 * @param int|null $untilDate
	 * @param bool|null $revokeMessages
	 * @return bool
	 * @throws TelegramMainException
	 * @see https://core.telegram.org/bots/api#banchatmember
	 */
	public function banChatMember(
		int|string $chatId,
		int        $userId,
		?int       $untilDate = null,
		?bool      $revokeMessages = null,
	): bool
	{
		return $this->sendRequest(
			method: __FUNCTION__,
			params: [
				"chat_id" => $chatId,
				"user_id" => $userId,
				"until_date" => $untilDate,
				"revoke_messages" => $revokeMessages,
			]
		)->isSuccess();
	}

	/**
	 * Используйте этот метод, чтобы разблокировать ранее заблокированного пользователя в супергруппе или канале.
	 * Пользователь не вернется в группу или канал автоматически, но сможет присоединиться по ссылке и т.д.
	 * Бот должен быть администратором, чтобы это работало.
	 *
	 * Use this method to unban a previously banned user in a supergroup or channel.
	 * The user will not return to the group or channel automatically, but will be able to join via link, etc.
	 * The bot must be an administrator for this to work.
	 *
	 * @param int|string $chatId
	 * @param int $userId
	 * @param bool $onlyIfBanned
	 * @return bool
	 * @throws TelegramMainException
	 * @see https://core.telegram.org/bots/api#unbanchatmember
	 */
	public function unbanChatMember(
		int|string $chatId,
		int        $userId,
		bool       $onlyIfBanned = true,
	): bool
	{
		return $this->sendRequest(
			method: __FUNCTION__,
			params: [
				"chat_id" => $chatId,
				"user_id" => $userId,
				"only_if_banned" => $onlyIfBanned,
			]
		)->isSuccess();
	}

	/**
	 * Используйте этот метод, чтобы ограничить пользователя в супергруппе.
	 * Бот должен быть администратором в супергруппе, чтобы это работало, и должен иметь соответствующие права администратора.
	 * Передайте True для всех разрешений, чтобы снять ограничения с пользователя.
	 * Возвращает True в случае успеха.
	 *
	 * Use this method to restrict a user in a supergroup.
	 * The bot must be an administrator in the supergroup for this to work and must have the appropriate administrator rights.
	 * Pass True for all permissions to lift restrictions from a user.
	 * Returns True on success.
	 *
	 * @param int|string $chatId
	 * @param int $userId
	 * @param Objects\ChatPermissions $permissions
	 * @param bool|null $useIndependentChatPermissions
	 * @param int|null $untilDate
	 * @return bool
	 * @throws TelegramMainException
	 * @see https://core.telegram.org/bots/api#restrictchatmember
	 */
	public function restrictChatMember(
		int|string              $chatId,
		int                     $userId,
		Objects\ChatPermissions $permissions,
		?bool                   $useIndependentChatPermissions = null,
		?int                    $untilDate = null,
	): bool
	{
		return $this->sendRequest(
			method: __FUNCTION__,
			params: [
				"chat_id" => $chatId,
				"user_id" => $userId,
				"permissions" => $permissions->getAsArray(),
				"use_independent_chat_permissions" => $useIndependentChatPermissions,
				"until_date" => $untilDate,
			]
		)->isSuccess();
	}

	/**
	 * Используйте этот метод, чтобы изменить права администратора в супергруппе или канале.
	 * Бот должен быть администратором в чате, чтобы это работало, и должен иметь соответствующие права администратора.
	 * Передайте False для всех логических параметров, чтобы понизить пользователя.
	 * Возвращает True в случае успеха.
	 *
	 * Use this method to promote or demote a user in a supergroup or a channel.
	 * The bot must be an administrator in the chat for this to work and must have the appropriate administrator rights.
	 * Pass False for all boolean parameters to demote a user.
	 * Returns True on success.
	 *
	 * @param int|string $chatId
	 * @param int $userId
	 * @param bool|null $isAnonymous
	 * @param bool|null $canManageChat
	 * @param bool|null $canDeleteMessages
	 * @param bool|null $canManageVideoChats
	 * @param bool|null $canRestrictMembers
	 * @param bool|null $canPromoteMembers
	 * @param bool|null $canChangeInfo
	 * @param bool|null $canInviteUsers
	 * @param bool|null $canPostStories
	 * @param bool|null $canEditStories
	 * @param bool|null $canDeleteStories
	 * @param bool|null $canPostMessages
	 * @param bool|null $canEditMessages
	 * @param bool|null $canPinMessages
	 * @param bool|null $canManageTopics
	 * @param bool|null $canManageDirectMessages
	 * @param bool|null $canManageTags
	 * @param bool|null $canSendWelcomeMessages
	 * @return bool
	 * @throws TelegramMainException
	 * @see https://core.telegram.org/bots/api#promotechatmember
	 */
	public function promoteChatMember(
		int|string $chatId,
		int        $userId,
		?bool      $isAnonymous = null,
		?bool      $canManageChat = null,
		?bool      $canDeleteMessages = null,
		?bool      $canManageVideoChats = null,
		?bool      $canRestrictMembers = null,
		?bool      $canPromoteMembers = null,
		?bool      $canChangeInfo = null,
		?bool      $canInviteUsers = null,
		?bool      $canPostStories = null,
		?bool      $canEditStories = null,
		?bool      $canDeleteStories = null,
		?bool      $canPostMessages = null,
		?bool      $canEditMessages = null,
		?bool      $canPinMessages = null,
		?bool      $canManageTopics = null,
		?bool      $canManageDirectMessages = null,
		?bool      $canManageTags = null,
		?bool      $canSendWelcomeMessages = null,
	): bool
	{
		return $this->sendRequest(
			method: __FUNCTION__,
			params: [
				"chat_id" => $chatId,
				"user_id" => $userId,
				"is_anonymous" => $isAnonymous,
				"can_manage_chat" => $canManageChat,
				"can_delete_messages" => $canDeleteMessages,
				"can_manage_video_chats" => $canManageVideoChats,
				"can_restrict_members" => $canRestrictMembers,
				"can_promote_members" => $canPromoteMembers,
				"can_change_info" => $canChangeInfo,
				"can_invite_users" => $canInviteUsers,
				"can_post_stories" => $canPostStories,
				"can_edit_stories" => $canEditStories,
				"can_delete_stories" => $canDeleteStories,
				"can_post_messages" => $canPostMessages,
				"can_edit_messages" => $canEditMessages,
				"can_pin_messages" => $canPinMessages,
				"can_manage_topics" => $canManageTopics,
				"can_manage_direct_messages" => $canManageDirectMessages,
				"can_manage_tags" => $canManageTags,
				"can_send_welcome_messages" => $canSendWelcomeMessages,
			]
		)->isSuccess();
	}

	/**
	 * Используйте этот метод, чтобы установить специальный заголовок для администратора в супергруппе, управляемой ботом.
	 * Use this method to set a custom title for an administrator in a supergroup promoted by the bot.
	 *
	 * @param int|string $chatId
	 * @param int $userId
	 * @param string $customTitle
	 * @return bool
	 * @throws TelegramMainException
	 * @see https://core.telegram.org/bots/api#setchatadministratorcustomtitle
	 */
	public function setChatAdministratorCustomTitle(
		int|string $chatId,
		int        $userId,
		string     $customTitle
	): bool
	{
		return $this->sendRequest(
			method: __FUNCTION__,
			params: [
				"chat_id" => $chatId,
				"user_id" => $userId,
				"custom_title" => $customTitle
			]
		)->isSuccess();
	}

	/**
	 * Используйте этот метод, чтобы заблокировать канал отправителя в супергруппе или канале.
	 * Пока чат не будет разблокирован, владелец заблокированного чата не сможет отправлять сообщения от имени любого из своих каналов.
	 * Бот должен быть администратором в супергруппе или канале, чтобы это работало, и должен иметь соответствующие права администратора.
	 *
	 * Use this method to ban a channel chat in a supergroup or a channel.
	 * Until the chat is unbanned, the owner of the banned chat won't be able to send messages on behalf any of their channels.
	 * The bot must be an administrator in the supergroup or channel for this to work and must have the appropriate administrator rights.
	 *
	 * @param int|string $chatId
	 * @param int $senderChatId
	 * @return bool
	 * @throws TelegramMainException
	 * @see https://core.telegram.org/bots/api#banchatsenderchat
	 */
	public function banChatSenderChat(
		int|string $chatId,
		int        $senderChatId,
	): bool
	{
		return $this->sendRequest(
			method: __FUNCTION__,
			params: [
				"chat_id" => $chatId,
				"sender_chat_id" => $senderChatId,
			]
		)->isSuccess();
	}

	/**
	 * Используйте этот метод, чтобы разблокировать канал отправителя в супергруппе или канале.
	 * Бот должен быть администратором в супергруппе или канале, чтобы это работало, и должен иметь соответствующие права администратора.
	 *
	 * Use this method to unban a previously banned channel chat in a supergroup or channel.
	 * The bot must be an administrator for this to work and must have the appropriate administrator rights.
	 *
	 * @param int|string $chatId
	 * @param int $senderChatId
	 * @return bool
	 * @throws TelegramMainException
	 * @see https://core.telegram.org/bots/api#unbanchatsenderchat
	 */
	public function unbanChatSenderChat(
		int|string $chatId,
		int        $senderChatId
	): bool
	{
		return $this->sendRequest(
			method: __FUNCTION__,
			params: [
				"chat_id" => $chatId,
				"sender_chat_id" => $senderChatId
			]
		)->isSuccess();
	}

	/**
	 * Используйте этот метод, чтобы установить разрешения для всех участников группы или супергруппы.
	 * Бот должен быть администратором в группе или супергруппе, чтобы это работало, и должен иметь права администратора can_restrict_members.
	 *
	 * Use this method to set default chat permissions for all members.
	 * The bot must be an administrator in the group or a supergroup for this to work and must have the can_restrict_members administrator rights.
	 *
	 * @param int|string $chatId
	 * @param Objects\ChatPermissions $permissions
	 * @param bool|null $useIndependentChatPermissions
	 * @return bool
	 * @throws TelegramMainException
	 * @see https://core.telegram.org/bots/api#setchatpermissions
	 */
	public function setChatPermissions(
		int|string              $chatId,
		Objects\ChatPermissions $permissions,
		?bool                   $useIndependentChatPermissions = null,
	): bool
	{
		return $this->sendRequest(
			method: __FUNCTION__,
			params: [
				"chat_id" => $chatId,
				"permissions" => $permissions->getAsArray(),
				"use_independent_chat_permissions" => $useIndependentChatPermissions,
			]
		)->isSuccess();
	}

	/**
	 * Используйте этот метод, чтобы ваш бот мог покинуть группу, супергруппу или канал.
	 * Use this method for your bot to leave a group, supergroup or channel.
	 *
	 * @param int|string $chatId
	 * @return bool
	 * @throws TelegramMainException
	 * @see https://core.telegram.org/bots/api#leavechat
	 */
	public function leaveChat(int|string $chatId): bool
	{
		return $this->sendRequest(
			method: __FUNCTION__,
			params: [
				"chat_id" => $chatId,
			]
		)->isSuccess();
	}

	/**
	 * Используйте этот метод, чтобы получить количество участников в чате.
	 * Use this method to get the number of members in a chat.
	 *
	 * @param int|string $chatId
	 * @return int
	 * @throws TelegramMainException
	 * @see https://core.telegram.org/bots/api#getchatmembercount
	 */
	public function getChatMemberCount(int|string $chatId): int
	{
		return (int)$this->sendRequest(method: __FUNCTION__, params: ["chat_id" => $chatId])->getData();
	}

	/**
	 * Используйте этот метод, чтобы редактировать текст и сообщения игры.
	 * На успех, если отредактированное сообщение не является встроенным сообщением, возвращается отредактированное сообщение, в противном случае возвращается True.
	 * Обратите внимание, что бизнес-сообщения, которые не были отправлены ботом и не содержат встроенной клавиатуры, могут быть отредактированы только в течение 48 часов с момента их отправки.
	 *
	 * Use this method to edit text and game messages.
	 * On success, if the edited message is not an inline message, the edited Message is returned, otherwise True is returned.
	 * Note that business messages that were not sent by the bot and do not contain an inline keyboard can only be edited within 48 hours from the time they were sent.
	 *
	 * @param int|string|null $chatId Идентификатор чата, например -1001234567890 или @channel; null для inline-сообщения.
	 * @param int|string|null $messageId Идентификатор сообщения в чате, например 42; null для inline-сообщения.
	 * @param string|null $text Новый текст сообщения, от 1 до 4096 символов после разбора сущностей.
	 * @param string|null $businessConnectionId
	 * @param string|null $inlineMessageId Идентификатор inline-сообщения; обязателен, если chatId и messageId не указаны.
	 * @param Enums\ParseModeEnum|null $parseMode
	 * @param array|null $entities
	 * @param Objects\LinkPreviewOptions|null $linkPreviewOptions
	 * @param null|Objects\InlineKeyboardMarkup $replyMarkup
	 * @param Objects\InputRichMessage|null $richMessage Новое содержимое rich-сообщения; обязательно, если text не указан.
	 * @return Objects\Message|bool Отредактированное сообщение в чате или true для inline-сообщения.
	 * @throws TelegramMainException
	 * @see https://core.telegram.org/bots/api#editmessagetext
	 */
	public function editMessageText(
		int|string|null             $chatId = null,
		int|string|null             $messageId = null,
		?string                     $text = null,
		?string                     $businessConnectionId = null,
		?string                     $inlineMessageId = null,
		?Enums\ParseModeEnum        $parseMode = null,
		?array                      $entities = null,
		?Objects\LinkPreviewOptions $linkPreviewOptions = null,
		mixed                       $replyMarkup = null,
		?Objects\InputRichMessage   $richMessage = null,
	): Objects\Message|bool
	{
		$result = $this->sendRequest(
			method: __FUNCTION__,
			params: [
				"chat_id" => $chatId,
				"message_id" => $messageId,
				"text" => $text,
				"rich_message" => $richMessage?->getAsArray(),
				"business_connection_id" => $businessConnectionId,
				"inline_message_id" => $inlineMessageId,
				"parse_mode" => $parseMode?->value,
				"entities" => $entities,
				"link_preview_options" => $linkPreviewOptions?->getAsArray(),
				"reply_markup" => $replyMarkup?->getAsArray(),
			],
			headers: ["Content-Type" => $richMessage !== null && $inlineMessageId === null ? "multipart/form-data" : "application/json"],
		)->getData();

		return is_bool($result) ? $result : new Objects\Message($result);
	}

	/**
	 * @deprecated
	 */
	public function stopPool(
		int|string                        $chatId,
		int                               $messageId,
		?string                           $businessConnectionId = null,
		Objects\InlineKeyboardMarkup|null $replyMarkup = null,
	): Objects\Poll
	{
		return $this->stopPoll(
			chatId: $chatId,
			messageId: $messageId,
			businessConnectionId: $businessConnectionId,
			replyMarkup: $replyMarkup,
		);
	}

	/**
	 * Используйте этот метод, чтобы остановить опрос, который был отправлен ботом.
	 * В случае успеха возвращается остановленный опрос.
	 *
	 * Use this method to stop a poll which was sent by the bot.
	 * On success, the stopped Poll is returned.
	 *
	 * @param int|string $chatId
	 * @param int $messageId
	 * @param string|null $businessConnectionId
	 * @param Objects\InlineKeyboardMarkup|null $replyMarkup
	 * @return Objects\Poll
	 * @see https://core.telegram.org/bots/api#stoppoll
	 */
	public function stopPoll(
		int|string                        $chatId,
		int                               $messageId,
		?string                           $businessConnectionId = null,
		Objects\InlineKeyboardMarkup|null $replyMarkup = null,
	): Objects\Poll
	{
		$response = $this->sendRequest(
			method: __FUNCTION__,
			params: [
				"business_connection_id" => $businessConnectionId,
				"chat_id" => $chatId,
				"message_id" => $messageId,
				"reply_markup" => $replyMarkup?->getAsArray(),
			],
		);

		return new Objects\Poll($response->getData());
	}

	/**
	 * Используйте этот метод, чтобы удалить сообщение.
	 * Use this method to delete a message.
	 *
	 * @param int|string $chatId
	 * @param int $messageId
	 * @return bool
	 * @throws TelegramMainException
	 * @see https://core.telegram.org/bots/api#deletemessage
	 */
	public function deleteMessage(int|string $chatId, int $messageId): bool
	{
		return $this->sendRequest(
			method: __FUNCTION__,
			params: [
				"chat_id" => $chatId,
				"message_id" => $messageId,
			]
		)->isSuccess();
	}

	/**
	 * Используйте этот метод, чтобы удалить несколько сообщений одновременно.
	 * Если некоторые из указанных сообщений не могут быть найдены, они будут пропущены.
	 *
	 * Use this method to delete multiple messages simultaneously.
	 * If some of the specified messages can't be found, they are skipped.
	 *
	 * @param int|string $chatId
	 * @param array $messageId
	 * @return bool
	 * @throws TelegramMainException
	 * @see https://core.telegram.org/bots/api#deletemessages
	 */
	public function deleteMessages(int|string $chatId, array $messageId): bool
	{
		return $this->sendRequest(
			method: __FUNCTION__,
			params: [
				"chat_id" => $chatId,
				"message_ids" => $messageId,
			]
		)->isSuccess();
	}

}
