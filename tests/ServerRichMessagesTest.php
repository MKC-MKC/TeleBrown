<?php

declare(strict_types=1);

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response as GuzzleResponse;
use Haikiri\TeleBrown\Objects;
use Haikiri\TeleBrown\TeleBrownServer;
use PHPUnit\Framework\TestCase;

final class TeleBrownServerRichMessagesTest extends TestCase
{

	public function testRichMessageUploadsReferencedMedia(): void
	{
		$path = tempnam(sys_get_temp_dir(), "telebrown-rich-");
		file_put_contents($path, "rich-media");
		try {
			$history = [];
			$server = $this->createServer($history, ["message_id" => 49, "rich_message" => ["blocks" => []]]);
			$rich = new Objects\InputRichMessage([
				"html" => '<p><img src="tg://photo?id=pic"></p>',
				"media" => [new Objects\InputRichMessageMedia(["id" => "pic", "media" => new Objects\InputMedia(["type" => "photo", "media" => $path])])],
				"is_rtl" => false,
			]);
			$message = $server->sendRichMessage(17, $rich, disableNotification: false, messageThreadId: 5, replyParameters: new Objects\ReplyParameters(["message_id" => 1]));
			self::assertSame(49, $message->getId());
			self::assertSame("/bot123:TOKEN/sendRichMessage", $history[0]["request"]->getUri()->getPath());
			$parts = $this->requestParts($history);
			$data = json_decode($parts["rich_message"]["contents"], true, 512, JSON_THROW_ON_ERROR);
			$attachment = $data["media"][0]["media"]["media"];
			self::assertStringStartsWith("attach://", $attachment);
			self::assertSame("rich-media", $parts[substr($attachment, 9)]["contents"]);
			self::assertSame("pic", $data["media"][0]["id"]);
			self::assertSame($rich->getHtml(), $data["html"]);
			self::assertFalse($data["is_rtl"]);
			self::assertSame("false", $parts["disable_notification"]["contents"]);
			self::assertSame("5", $parts["message_thread_id"]["contents"]);
			self::assertSame(["message_id" => 1], json_decode($parts["reply_parameters"]["contents"], true, 512, JSON_THROW_ON_ERROR));
			self::assertSame($path, $rich->getAsArray()["media"][0]["media"]["media"]);
		} finally {
			unlink($path);
		}
	}

	private function createServer(array &$history, mixed $result): TeleBrownServer
	{
		$handler = HandlerStack::create(new MockHandler([new GuzzleResponse(200, [], json_encode(["ok" => true, "result" => $result], JSON_THROW_ON_ERROR))]));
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

	private function requestParts(array $history): array
	{
		$request = $history[0]["request"];
		self::assertMatchesRegularExpression('/^multipart\/form-data; boundary=.+$/', $request->getHeaderLine("Content-Type"));
		preg_match('/boundary=(.+)$/', $request->getHeaderLine("Content-Type"), $boundary);
		$parts = [];

		foreach (explode("--" . $boundary[1], (string)$request->getBody()) as $part) {
			if (!str_contains($part, "Content-Disposition:")) continue;
			[$headers, $contents] = explode("\r\n\r\n", $part, 2);
			preg_match('/name="([^"]+)"/', $headers, $name);
			preg_match('/filename="([^"]+)"/', $headers, $filename);
			$parts[$name[1]] = ["contents" => substr($contents, 0, -2), "filename" => $filename[1] ?? null];
		}

		return $parts;
	}

	public function testRichDraftUsesJsonAndPreservesStopOptions(): void
	{
		$history = [];
		$server = $this->createServer($history, true);
		$rich = new Objects\InputRichMessage([
			"markdown" => "**Text**", "is_rtl" => false,
			"media" => [new Objects\InputRichMessageMedia(["id" => "voice", "media" => new Objects\InputMedia(["type" => "voice_note", "media" => "file-id", "duration" => 8])])],
		]);
		self::assertTrue($server->sendRichMessageDraft(17, 1, $rich, messageThreadId: 5, canStop: true, keepOnStop: false));
		$request = $history[0]["request"];
		self::assertSame("application/json", $request->getHeaderLine("Content-Type"));
		self::assertSame("/bot123:TOKEN/sendRichMessageDraft", $request->getUri()->getPath());
		self::assertSame([
			"chat_id" => 17, "draft_id" => 1, "rich_message" => $rich->getAsArray(),
			"message_thread_id" => 5, "can_stop" => true, "keep_on_stop" => false,
		], json_decode((string)$request->getBody(), true, 512, JSON_THROW_ON_ERROR));
	}

	public function testRichMessageEditUploadsFileInChat(): void
	{
		$path = tempnam(sys_get_temp_dir(), "telebrown-rich-edit-");
		file_put_contents($path, "edited-photo");
		try {
			$history = [];
			$server = $this->createServer($history, ["message_id" => 50]);
			$rich = new Objects\InputRichMessage(["blocks" => [["type" => "photo", "photo" => new Objects\InputMedia(["type" => "photo", "media" => $path])]]]);
			self::assertSame(50, $server->editMessageText(17, 50, richMessage: $rich)->getId());
			$parts = $this->requestParts($history);
			$data = json_decode($parts["rich_message"]["contents"], true, 512, JSON_THROW_ON_ERROR);
			$attachment = $data["blocks"][0]["photo"]["media"];
			self::assertStringStartsWith("attach://", $attachment);
			self::assertSame("edited-photo", $parts[substr($attachment, 9)]["contents"]);
			self::assertArrayNotHasKey("text", $parts);
		} finally {
			unlink($path);
		}
	}

	public function testInlineRichMessageEditUsesExistingFile(): void
	{
		$history = [];
		$server = $this->createServer($history, true);
		$rich = new Objects\InputRichMessage(["blocks" => [["type" => "photo", "photo" => new Objects\InputMedia(["type" => "photo", "media" => "file-id"])]]]);
		self::assertTrue($server->editMessageText(inlineMessageId: "inline-id", richMessage: $rich));
		$request = $history[0]["request"];
		self::assertSame("application/json", $request->getHeaderLine("Content-Type"));
		self::assertSame(["rich_message" => $rich->getAsArray(), "inline_message_id" => "inline-id"], json_decode((string)$request->getBody(), true, 512, JSON_THROW_ON_ERROR));
	}

	public function testRichReplyPreservesFormattedQuoteInRequestAndResponse(): void
	{
		$history = [];
		$quote = ["Текст ", ["type" => "bold", "text" => "цитаты"]];
		$reply = new Objects\ReplyParameters(["message_id" => 42, "quote_rich_texts" => $quote]);
		$server = $this->createServer($history, [
			"message_id" => 43, "quote" => ["text" => "Текст цитаты", "rich_texts" => $quote, "position" => 0],
		]);
		$message = $server->sendRichMessage(
			17,
			new Objects\InputRichMessage(["blocks" => [["type" => "paragraph", "text" => "Ответ"]]]),
			replyParameters: $reply,
		);

		self::assertSame($quote, $reply->getQuoteRichTexts());
		self::assertNull((new Objects\ReplyParameters([]))->getQuoteRichTexts());
		self::assertSame([], (new Objects\ReplyParameters(["quote_rich_texts" => []]))->getQuoteRichTexts());
		$parts = $this->requestParts($history);
		self::assertSame(
			["message_id" => 42, "quote_rich_texts" => $quote],
			json_decode($parts["reply_parameters"]["contents"], true, 512, JSON_THROW_ON_ERROR),
		);
		self::assertSame($quote, $message->getQuote()["rich_texts"]);
	}

}
