<?php

declare(strict_types=1);

use Haikiri\TeleBrown\Enums\ParseModeEnum;
use Haikiri\TeleBrown\Response;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . "/LegacyServer.php";

final class LegacySignaturesTest extends TestCase
{

	public function testLegacyOverridesLoadAndKeepPositionalAndNamedArguments(): void
	{
		$methods = array_filter(
			(new ReflectionClass(LegacyServer::class))->getMethods(),
			static fn(ReflectionMethod $method): bool => $method->getDeclaringClass()->getName() === LegacyServer::class,
		);
		self::assertCount(15, $methods);

		$server = new class("https://telegram.example.test", "123:TOKEN") extends LegacyServer {
			public array $requests = [];

			public function sendRequest(string $method, array $params = [], array $headers = ["Content-Type" => "application/json"]): object
			{
				$this->requests[] = ["method" => $method, "params" => $params];
				return Response::fromResponse(["ok" => true, "result" => ["message_id" => 42]]);
			}
		};
		$message = $server->sendMessage(17, "0", parseMode: ParseModeEnum::HTML);
		self::assertSame(42, $message->getId());
		self::assertSame("sendMessage", $server->requests[0]["method"]);
		self::assertSame(17, $server->requests[0]["params"]["chat_id"]);
		self::assertSame("0", $server->requests[0]["params"]["text"]);
		self::assertSame("HTML", $server->requests[0]["params"]["parse_mode"]);

		self::assertTrue($server->verifyUser(123, customDescription: "Example"));
		self::assertSame(["user_id" => 123, "custom_description" => "Example"], $server->requests[1]["params"]);
		self::assertTrue($server->verifyChat("@example", customDescription: "Example"));
		self::assertSame(["chat_id" => "@example", "custom_description" => "Example"], $server->requests[2]["params"]);
	}

}
