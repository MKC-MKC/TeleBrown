<?php

declare(strict_types=1);

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response as GuzzleResponse;
use Haikiri\TeleBrown\Exceptions\TelegramMainException;
use Haikiri\TeleBrown\Objects\ResponseParameters;
use Haikiri\TeleBrown\TeleBrownServer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ServerErrorsTest extends TestCase
{

	/**
	 * Подбираем нарушения типов обязательных значений объекта ResponseParameters.
	 *
	 * @return array<string, array{mixed, class-string<Throwable>}>
	 */
	public static function malformedParameters(): array
	{
		return [
			"non-object" => ["30", TypeError::class],
			"null-object" => [null, TypeError::class],
			"string-retry" => [["retry_after" => "30"], UnexpectedValueException::class],
			"null-retry" => [["retry_after" => null], UnexpectedValueException::class],
			"fractional-retry" => [["retry_after" => 0.5], UnexpectedValueException::class],
			"boolean-migration" => [["migrate_to_chat_id" => true], UnexpectedValueException::class],
			"string-migration" => [["migrate_to_chat_id" => "-1001234567890"], UnexpectedValueException::class],
		];
	}

	public function testTelegramHttpErrorsPreserveDescriptionAndCodeWithoutToken(): void
	{
		$errors = [
			[400, "Bad Request: message to delete not found"],
			[403, "Forbidden: bot was blocked by the user"],
			[429, "Too Many Requests: retry after 30"],
		];
		$server = $this->createServer(array_map(
			static fn(array $error): GuzzleResponse => new GuzzleResponse(
				$error[0], [], json_encode([
				"ok" => false, "error_code" => $error[0], "description" => $error[1],
			], JSON_THROW_ON_ERROR),
			),
			$errors,
		));

		foreach ($errors as [$code, $description]) {
			try {
				$server->deleteMessage(17, 42);
				self::fail("Expected a Telegram API exception");
			} catch (TelegramMainException $e) {
				self::assertSame($code, $e->getCode());
				self::assertSame($description, $e->getMessage());
				self::assertStringNotContainsString("123:SECRET_TOKEN", (string)$e);
				self::assertStringNotContainsString("telegram.example.test", (string)$e);
				self::assertNull($e->getPrevious());
				self::assertNull($e->getParameters());
			}
		}
	}

	private function createServer(array $responses): TeleBrownServer
	{
		$handler = HandlerStack::create(new MockHandler($responses));

		return new class("https://telegram.example.test", "123:SECRET_TOKEN", $handler) extends TeleBrownServer {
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

	public function testFloodControlPreservesRetryParameters(): void
	{
		$server = $this->createServer([new GuzzleResponse(429, [], json_encode([
			"ok" => false, "error_code" => 429, "description" => "Too Many Requests: retry after 30",
			"parameters" => ["retry_after" => 30],
		], JSON_THROW_ON_ERROR))]);

		try {
			$server->sendMessage(17, "Hello");
			self::fail("Expected a Telegram API exception");
		} catch (TelegramMainException $e) {
			self::assertSame(429, $e->getCode());
			self::assertSame("Too Many Requests: retry after 30", $e->getMessage());
			self::assertInstanceOf(ResponseParameters::class, $e->getParameters());
			self::assertSame(30, $e->getParameters()->getRetryAfter());
			self::assertNull($e->getParameters()->getMigrateToChatId());
			self::assertSame(["retry_after" => 30], $e->getParameters()->getAsArray());
			self::assertStringNotContainsString("123:SECRET_TOKEN", (string)$e);
			self::assertNull($e->getPrevious());
		}
	}

	public function testGroupMigrationPreservesLargeNegativeChatId(): void
	{
		$server = $this->createServer([new GuzzleResponse(400, [], json_encode([
			"ok" => false, "error_code" => 400, "description" => "Bad Request: group chat was upgraded to a supergroup chat",
			"parameters" => ["migrate_to_chat_id" => -1001234567890],
		], JSON_THROW_ON_ERROR))]);

		try {
			$server->sendMessage(-17, "Hello");
			self::fail("Expected a Telegram API exception");
		} catch (TelegramMainException $e) {
			self::assertSame(400, $e->getCode());
			self::assertSame("Bad Request: group chat was upgraded to a supergroup chat", $e->getMessage());
			self::assertSame(-1001234567890, $e->getParameters()->getMigrateToChatId());
			self::assertNull($e->getParameters()->getRetryAfter());
		}
	}

	public function testExceptionConstructorPreservesPreviousArgument(): void
	{
		$previous = new LogicException("Previous exception");
		$exception = new TelegramMainException("Failure", 7, $previous);

		self::assertSame($previous, $exception->getPrevious());
		self::assertNull($exception->getParameters());
	}

	/**
	 * Проверяем, что некорректный контракт не превращается в разрешение на повторную отправку.
	 *
	 * @param mixed $parameters Например, строка вместо объекта или retry_after вместо Integer.
	 * @param class-string<Throwable> $exception Ожидаемый отказ разбора параметров API.
	 */
	#[DataProvider("malformedParameters")]
	public function testMalformedParametersAreRejected(mixed $parameters, string $exception): void
	{
		$server = $this->createServer([new GuzzleResponse(429, [], json_encode([
			"ok" => false, "error_code" => 429, "description" => "Too Many Requests",
			"parameters" => $parameters,
		], JSON_THROW_ON_ERROR))]);

		$this->expectException($exception);
		$server->sendMessage(17, "Hello");
	}

	public function testConnectionFailureDoesNotRetainSecretUrlInExceptionChain(): void
	{
		$secretUrl = "https://telegram.example.test/bot123:SECRET_TOKEN/sendMessage";
		$server = $this->createServer([
			new ConnectException("Connection failed for " . $secretUrl, new Request("POST", $secretUrl)),
		]);

		try {
			$server->sendMessage(17, "Hello");
			self::fail("Expected a transport exception");
		} catch (TelegramMainException $e) {
			self::assertSame("Unable to send Telegram API request", $e->getMessage());
			self::assertStringNotContainsString("123:SECRET_TOKEN", (string)$e);
			self::assertStringNotContainsString("telegram.example.test", (string)$e);
			self::assertNull($e->getPrevious());
		}
	}

}
