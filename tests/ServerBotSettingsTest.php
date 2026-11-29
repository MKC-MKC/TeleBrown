<?php

declare(strict_types=1);

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response as GuzzleResponse;
use Haikiri\TeleBrown\Enums;
use Haikiri\TeleBrown\Objects;
use Haikiri\TeleBrown\TeleBrownServer;
use PHPUnit\Framework\TestCase;

final class TeleBrownServerBotSettingsTest extends TestCase
{

	public function testBotInfoKeepsUserCompatibilityAndExposesSettings(): void
	{
		$history = [];
		$data = [
			"id" => 123, "is_bot" => true, "first_name" => "Example", "username" => "example_bot",
			"active_usernames" => ["example_bot", "example_app"], "inline_query_placeholder" => "Поиск",
			"can_join_groups" => true, "can_read_all_group_messages" => false,
			"supports_guest_queries" => true, "supports_inline_queries" => true,
			"needs_inline_query_location" => true, "can_connect_to_business" => false,
			"has_main_web_app" => false, "has_topics_enabled" => true, "allows_users_to_create_topics" => false,
			"has_topic_sidebar" => true, "can_manage_bots" => false, "supports_join_request_queries" => true,
		];
		$bot = $this->createServer($history, $data)->getMe();

		self::assertInstanceOf(Objects\BotFullInfo::class, $bot);
		self::assertInstanceOf(Objects\User::class, $bot);
		self::assertSame(123, $bot->getId());
		self::assertTrue($bot->isBot());
		self::assertSame("Example", $bot->getFirstName());
		self::assertSame("example_bot", $bot->getUsername());
		self::assertSame(["example_bot", "example_app"], $bot->getActiveUsernames());
		self::assertSame("Поиск", $bot->getInlineQueryPlaceholder());
		self::assertTrue($bot->canJoinGroups());
		self::assertFalse($bot->canReadAllGroupMessages());
		self::assertTrue($bot->supportsGuestQueries());
		self::assertTrue($bot->supportsInlineQueries());
		self::assertTrue($bot->needsInlineQueryLocation());
		self::assertFalse($bot->canConnectToBusiness());
		self::assertFalse($bot->hasMainWebApp());
		self::assertTrue($bot->hasTopicsEnabled());
		self::assertFalse($bot->allowsUsersToCreateTopics());
		self::assertTrue($bot->hasTopicSidebar());
		self::assertFalse($bot->canManageBots());
		self::assertTrue($bot->supportsJoinRequestQueries());
		self::assertSame($data, $bot->getAsArray());
	}

	public function testBotInfoHandlesMissingOptionalFieldsAndFalseSettings(): void
	{
		$history = [];
		$bot = $this->createServer($history, [
			"id" => 123, "is_bot" => true, "first_name" => "Example",
			"needs_inline_query_location" => false, "has_topic_sidebar" => false,
		])->getMe();

		self::assertSame([], $bot->getActiveUsernames());
		self::assertNull($bot->getInlineQueryPlaceholder());
		self::assertFalse($bot->needsInlineQueryLocation());
		self::assertFalse($bot->hasTopicSidebar());
		self::assertSame("", $bot->getUsername());
	}

	public function testBotInfoKeepsLegacyGetMeOverrideSignature(): void
	{
		$server = new class("https://telegram.example.test", "123:TOKEN") extends TeleBrownServer {
			public function getMe(): Objects\User
			{
				return new Objects\User(["id" => 123, "is_bot" => true, "first_name" => "Example"]);
			}
		};

		self::assertInstanceOf(Objects\User::class, $server->getMe());
		self::assertSame(123, $server->getMe()->getId());
	}

	public function testSettingsPreserveFalseZeroAndEmptyPlaceholder(): void
	{
		$history = [];
		self::assertTrue($this->createServer($history, true)->setMySettings(
			supportsInlineQueries: false,
			inlineQueryPlaceholder: "",
			needsInlineQueryLocation: false,
			inlineFeedbackShareDenominator: 0,
			canJoinGroups: false,
			canReadAllGroupMessages: false,
			canConnectToBusiness: false,
			canManageBots: false,
			supportsGuestQueries: false,
			supportsJoinRequestQueries: false,
			hasTopicsEnabled: false,
			allowsUsersToCreateTopics: false,
			hasTopicSidebar: false,
			canCommunicateWithBots: false,
			callbackQueryMode: "inline",
		));

		self::assertSame("/bot123:TOKEN/setMySettings", $history[0]["request"]->getUri()->getPath());
		self::assertSame([
			"supports_inline_queries" => false, "inline_query_placeholder" => "",
			"needs_inline_query_location" => false, "inline_feedback_share_denominator" => 0,
			"can_join_groups" => false, "can_read_all_group_messages" => false,
			"can_connect_to_business" => false, "can_manage_bots" => false,
			"supports_guest_queries" => false, "supports_join_request_queries" => false,
			"has_topics_enabled" => false, "allows_users_to_create_topics" => false,
			"has_topic_sidebar" => false, "can_communicate_with_bots" => false, "callback_query_mode" => "inline",
		], json_decode((string)$history[0]["request"]->getBody(), true, 512, JSON_THROW_ON_ERROR));
	}

	public function testSettingsOmitUnspecifiedValues(): void
	{
		$history = [];
		self::assertTrue($this->createServer($history, true)->setMySettings(hasTopicSidebar: true));
		self::assertSame(
			["has_topic_sidebar" => true],
			json_decode((string)$history[0]["request"]->getBody(), true, 512, JSON_THROW_ON_ERROR),
		);
	}

	public function testManagedAccessPreservesFalseAndEmptyUsers(): void
	{
		$history = [];
		self::assertTrue($this->createServer($history, true)->setManagedBotAccessSettings(456, false, []));
		self::assertSame(["user_id" => 456, "is_access_restricted" => false, "added_user_ids" => []], json_decode((string)$history[0]["request"]->getBody(), true, 512, JSON_THROW_ON_ERROR));
	}

	private function createServer(array &$history, mixed $result): TeleBrownServer
	{
		$mock = new MockHandler([new GuzzleResponse(200, [], json_encode(["ok" => true, "result" => $result], JSON_THROW_ON_ERROR))]);
		$handler = HandlerStack::create($mock);
		$handler->push(Middleware::history($history));

		return new class("https://telegram.example.test", "123:TOKEN", $handler) extends TeleBrownServer {
			public function __construct(string $url, string $token, private readonly HandlerStack $handler)
			{
				parent::__construct($url, $token);
			}

			protected function createClient(array $options): Client
			{
				$options["handler"] = $this->handler;
				return parent::createClient($options);
			}
		};
	}

	public function testManagedAccessHydratesUsersAndPreservesEmptyList(): void
	{
		$history = [];
		$settings = $this->createServer($history, ["is_access_restricted" => true, "added_users" => [["id" => 123, "is_bot" => false, "first_name" => "Иван"]]])->getManagedBotAccessSettings(456);
		self::assertTrue($settings->isAccessRestricted());
		self::assertSame(123, $settings->getAddedUsers()[0]->getId());
		self::assertSame([], (new Objects\BotAccessSettings(["is_access_restricted" => false]))->getAddedUsers());
		self::assertFalse((new Objects\BotAccessSettings(["is_access_restricted" => false]))->isAccessRestricted());
	}

	public function testAdministratorRightsSerializeFalseAndCanBeCleared(): void
	{
		$history = [];
		self::assertTrue($this->createServer($history, true)->setMyDefaultAdministratorRights(new Objects\ChatAdministratorRights(["is_anonymous" => false, "can_manage_chat" => true]), false));
		self::assertSame(["rights" => ["is_anonymous" => false, "can_manage_chat" => true], "for_channels" => false], json_decode((string)$history[0]["request"]->getBody(), true, 512, JSON_THROW_ON_ERROR));
		$history = [];
		self::assertTrue($this->createServer($history, true)->setMyDefaultAdministratorRights());
		self::assertSame([], json_decode((string)$history[0]["request"]->getBody(), true, 512, JSON_THROW_ON_ERROR));
	}

	public function testCommandsAreHydratedAndEmptyResultIsAllowed(): void
	{
		$history = [];
		$commands = $this->createServer($history, [["command" => "start", "description" => "Начать", "is_ephemeral" => true]])->getMyCommands(new Objects\BotCommandScope(["type" => "chat_member", "chat_id" => -100123, "user_id" => 456]), "");
		self::assertSame("start", $commands[0]->getCommand());
		self::assertSame("Начать", $commands[0]->getDescription());
		self::assertTrue($commands[0]->isEphemeral());
		self::assertSame(["scope" => ["type" => "chat_member", "chat_id" => -100123, "user_id" => 456], "language_code" => ""], json_decode((string)$history[0]["request"]->getBody(), true, 512, JSON_THROW_ON_ERROR));
		$history = [];
		self::assertSame([], $this->createServer($history, [])->getMyCommands());
	}

	public function testCommandModelsSerializeWithScopeAndEmptyLanguage(): void
	{
		$history = [];
		self::assertTrue($this->createServer($history, true)->setMyCommands([new Objects\BotCommand(["command" => "start", "description" => "Начать", "is_ephemeral" => false])], new Objects\BotCommandScope(["type" => "default"]), ""));
		self::assertSame(["commands" => [["command" => "start", "description" => "Начать", "is_ephemeral" => false]], "scope" => ["type" => "default"], "language_code" => ""], json_decode((string)$history[0]["request"]->getBody(), true, 512, JSON_THROW_ON_ERROR));
	}

	public function testMenuButtonHydratesWebAppAndDefaultVariant(): void
	{
		$history = [];
		$button = $this->createServer($history, ["type" => "web_app", "text" => "Открыть", "web_app" => ["url" => "https://example.com/app"]])->getChatMenuButton();
		self::assertSame("web_app", $button->getType());
		self::assertSame("Открыть", $button->getText());
		self::assertSame("https://example.com/app", $button->getWebApp()->getUrl());
		$default = new Objects\MenuButton(["type" => "default"]);
		self::assertNull($default->getText());
		self::assertNull($default->getWebApp());
	}

	public function testMenuButtonSerializesNestedWebApp(): void
	{
		$history = [];
		self::assertTrue($this->createServer($history, true)->setChatMenuButton(menuButton: new Objects\MenuButton(["type" => "web_app", "text" => "Открыть", "web_app" => new Objects\WebAppInfo(["url" => "https://example.com/app"])])));
		self::assertSame(["menu_button" => ["type" => "web_app", "text" => "Открыть", "web_app" => ["url" => "https://example.com/app"]]], json_decode((string)$history[0]["request"]->getBody(), true, 512, JSON_THROW_ON_ERROR));
	}

	public function testVerificationPreservesLegacyDescriptionAndFormattedLinks(): void
	{
		foreach (["verifyUser" => ["user_id", 123], "verifyChat" => ["chat_id", "@example"]] as $method => [$key, $target]) {
			$history = [];
			self::assertTrue($this->createServer($history, true)->$method($target, ""));
			self::assertSame(
				[$key => $target, "custom_description" => ""],
				json_decode((string)$history[0]["request"]->getBody(), true, 512, JSON_THROW_ON_ERROR),
			);

			$history = [];
			self::assertTrue($this->createServer($history, true)->sendRequest($method, [
				$key => $target, "custom_description" => '<a href="https://example.test">Example</a>',
				"custom_description_parse_mode" => Enums\ParseModeEnum::HTML->value,
			])->isSuccess());
			self::assertSame(
				"HTML",
				json_decode((string)$history[0]["request"]->getBody(), true, 512, JSON_THROW_ON_ERROR)["custom_description_parse_mode"],
			);

			$history = [];
			$entity = ["type" => "text_link", "offset" => 0, "length" => 7, "url" => "https://example.test"];
			self::assertTrue($this->createServer($history, true)->sendRequest($method, [
				$key => $target, "custom_description" => "Example",
				"custom_description_entities" => [new Objects\MessageEntity($entity)],
			])->isSuccess());
			self::assertSame(
				[$key => $target, "custom_description" => "Example", "custom_description_entities" => [$entity]],
				json_decode((string)$history[0]["request"]->getBody(), true, 512, JSON_THROW_ON_ERROR),
			);
		}
	}

}
