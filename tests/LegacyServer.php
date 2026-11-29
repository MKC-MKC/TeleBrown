<?php

declare(strict_types=1);

use Haikiri\TeleBrown\Enums;
use Haikiri\TeleBrown\Objects;
use Haikiri\TeleBrown\TeleBrownServer;

class LegacyServer extends TeleBrownServer
{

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
		return parent::sendMessage(...func_get_args());
	}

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
		return parent::sendPhoto(...func_get_args());
	}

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
		return parent::sendDocument(...func_get_args());
	}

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
		return parent::sendVideo(...func_get_args());
	}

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
		return parent::sendContact(...func_get_args());
	}

	public function sendVoice(
		int|string                                                                                                   $chatId,
		string                                                                                                       $voice,
		string|null                                                                                                  $businessConnectionId = null,
		int|null                                                                                                     $messageThreadId = null,
		int|null                                                                                                     $directMessagesTopicId = null,
		Objects\EphemeralMessageParameters|null                                                                      $ephemeralMessageParameters = null,
		string|null                                                                                                  $caption = null,
		Enums\ParseModeEnum|null                                                                                     $parseMode = null,
		array|null                                                                                                   $captionEntities = null,
		int|null                                                                                                     $duration = null,
		bool|null                                                                                                    $disableNotification = null,
		bool|null                                                                                                    $protectContent = null,
		bool|null                                                                                                    $allowPaidBroadcast = null,
		string|null                                                                                                  $messageEffectId = null,
		Objects\SuggestedPostParameters|null                                                                         $suggestedPostParameters = null,
		Objects\ReplyParameters|null                                                                                 $replyParameters = null,
		Objects\InlineKeyboardMarkup|Objects\ReplyKeyboardMarkup|Objects\ReplyKeyboardRemove|Objects\ForceReply|null $replyMarkup = null,
	): Objects\Message
	{
		return parent::sendVoice(...func_get_args());
	}

	public function sendAudio(
		int|string                                                                                                   $chatId,
		string                                                                                                       $audio,
		string|null                                                                                                  $businessConnectionId = null,
		int|null                                                                                                     $messageThreadId = null,
		int|null                                                                                                     $directMessagesTopicId = null,
		Objects\EphemeralMessageParameters|null                                                                      $ephemeralMessageParameters = null,
		string|null                                                                                                  $caption = null,
		Enums\ParseModeEnum|null                                                                                     $parseMode = null,
		array|null                                                                                                   $captionEntities = null,
		int|null                                                                                                     $duration = null,
		string|null                                                                                                  $performer = null,
		string|null                                                                                                  $title = null,
		string|null                                                                                                  $thumbnail = null,
		bool|null                                                                                                    $disableNotification = null,
		bool|null                                                                                                    $protectContent = null,
		bool|null                                                                                                    $allowPaidBroadcast = null,
		string|null                                                                                                  $messageEffectId = null,
		Objects\SuggestedPostParameters|null                                                                         $suggestedPostParameters = null,
		Objects\ReplyParameters|null                                                                                 $replyParameters = null,
		Objects\InlineKeyboardMarkup|Objects\ReplyKeyboardMarkup|Objects\ReplyKeyboardRemove|Objects\ForceReply|null $replyMarkup = null,
	): Objects\Message
	{
		return parent::sendAudio(...func_get_args());
	}

	public function sendAnimation(
		int|string                                                                                                   $chatId,
		string                                                                                                       $animation,
		string|null                                                                                                  $businessConnectionId = null,
		int|null                                                                                                     $messageThreadId = null,
		int|null                                                                                                     $directMessagesTopicId = null,
		Objects\EphemeralMessageParameters|null                                                                      $ephemeralMessageParameters = null,
		int|null                                                                                                     $duration = null,
		int|null                                                                                                     $width = null,
		int|null                                                                                                     $height = null,
		string|null                                                                                                  $thumbnail = null,
		string|null                                                                                                  $caption = null,
		Enums\ParseModeEnum|null                                                                                     $parseMode = null,
		array|null                                                                                                   $captionEntities = null,
		bool|null                                                                                                    $showCaptionAboveMedia = null,
		bool|null                                                                                                    $hasSpoiler = null,
		bool|null                                                                                                    $disableNotification = null,
		bool|null                                                                                                    $protectContent = null,
		bool|null                                                                                                    $allowPaidBroadcast = null,
		string|null                                                                                                  $messageEffectId = null,
		Objects\SuggestedPostParameters|null                                                                         $suggestedPostParameters = null,
		Objects\ReplyParameters|null                                                                                 $replyParameters = null,
		Objects\InlineKeyboardMarkup|Objects\ReplyKeyboardMarkup|Objects\ReplyKeyboardRemove|Objects\ForceReply|null $replyMarkup = null,
	): Objects\Message
	{
		return parent::sendAnimation(...func_get_args());
	}

	public function sendVideoNote(
		int|string                                                                                                   $chatId,
		string                                                                                                       $videoNote,
		string|null                                                                                                  $businessConnectionId = null,
		int|null                                                                                                     $messageThreadId = null,
		int|null                                                                                                     $directMessagesTopicId = null,
		Objects\EphemeralMessageParameters|null                                                                      $ephemeralMessageParameters = null,
		int|null                                                                                                     $duration = null,
		int|null                                                                                                     $length = null,
		string|null                                                                                                  $thumbnail = null,
		bool|null                                                                                                    $disableNotification = null,
		bool|null                                                                                                    $protectContent = null,
		bool|null                                                                                                    $allowPaidBroadcast = null,
		string|null                                                                                                  $messageEffectId = null,
		Objects\SuggestedPostParameters|null                                                                         $suggestedPostParameters = null,
		Objects\ReplyParameters|null                                                                                 $replyParameters = null,
		Objects\InlineKeyboardMarkup|Objects\ReplyKeyboardMarkup|Objects\ReplyKeyboardRemove|Objects\ForceReply|null $replyMarkup = null,
	): Objects\Message
	{
		return parent::sendVideoNote(...func_get_args());
	}

	public function sendLivePhoto(
		int|string                                                                                                   $chatId,
		string                                                                                                       $livePhoto,
		string                                                                                                       $photo,
		string|null                                                                                                  $businessConnectionId = null,
		int|null                                                                                                     $messageThreadId = null,
		int|null                                                                                                     $directMessagesTopicId = null,
		Objects\EphemeralMessageParameters|null                                                                      $ephemeralMessageParameters = null,
		string|null                                                                                                  $caption = null,
		Enums\ParseModeEnum|null                                                                                     $parseMode = null,
		array|null                                                                                                   $captionEntities = null,
		bool|null                                                                                                    $showCaptionAboveMedia = null,
		bool|null                                                                                                    $hasSpoiler = null,
		bool|null                                                                                                    $disableNotification = null,
		bool|null                                                                                                    $protectContent = null,
		bool|null                                                                                                    $allowPaidBroadcast = null,
		string|null                                                                                                  $messageEffectId = null,
		Objects\SuggestedPostParameters|null                                                                         $suggestedPostParameters = null,
		Objects\ReplyParameters|null                                                                                 $replyParameters = null,
		Objects\InlineKeyboardMarkup|Objects\ReplyKeyboardMarkup|Objects\ReplyKeyboardRemove|Objects\ForceReply|null $replyMarkup = null,
	): Objects\Message
	{
		return parent::sendLivePhoto(...func_get_args());
	}

	public function sendRichMessage(
		int|string                                                                                                   $chatId,
		Objects\InputRichMessage                                                                                     $richMessage,
		string|null                                                                                                  $businessConnectionId = null,
		int|null                                                                                                     $messageThreadId = null,
		int|null                                                                                                     $directMessagesTopicId = null,
		Objects\EphemeralMessageParameters|null                                                                      $ephemeralMessageParameters = null,
		bool|null                                                                                                    $disableNotification = null,
		bool|null                                                                                                    $protectContent = null,
		bool|null                                                                                                    $allowPaidBroadcast = null,
		string|null                                                                                                  $messageEffectId = null,
		Objects\SuggestedPostParameters|null                                                                         $suggestedPostParameters = null,
		Objects\ReplyParameters|null                                                                                 $replyParameters = null,
		Objects\InlineKeyboardMarkup|Objects\ReplyKeyboardMarkup|Objects\ReplyKeyboardRemove|Objects\ForceReply|null $replyMarkup = null,
	): Objects\Message
	{
		return parent::sendRichMessage(...func_get_args());
	}

	public function sendVenue(
		int|string                                                                                                   $chatId,
		float                                                                                                        $latitude,
		float                                                                                                        $longitude,
		string                                                                                                       $title,
		string                                                                                                       $address,
		string|null                                                                                                  $businessConnectionId = null,
		int|null                                                                                                     $messageThreadId = null,
		int|null                                                                                                     $directMessagesTopicId = null,
		Objects\EphemeralMessageParameters|null                                                                      $ephemeralMessageParameters = null,
		string|null                                                                                                  $foursquareId = null,
		string|null                                                                                                  $foursquareType = null,
		string|null                                                                                                  $googlePlaceId = null,
		string|null                                                                                                  $googlePlaceType = null,
		bool|null                                                                                                    $disableNotification = null,
		bool|null                                                                                                    $protectContent = null,
		bool|null                                                                                                    $allowPaidBroadcast = null,
		string|null                                                                                                  $messageEffectId = null,
		Objects\SuggestedPostParameters|null                                                                         $suggestedPostParameters = null,
		Objects\ReplyParameters|null                                                                                 $replyParameters = null,
		Objects\InlineKeyboardMarkup|Objects\ReplyKeyboardMarkup|Objects\ReplyKeyboardRemove|Objects\ForceReply|null $replyMarkup = null,
	): Objects\Message
	{
		return parent::sendVenue(...func_get_args());
	}

	public function sendSticker(
		int|string                                                                                                   $chatId,
		string                                                                                                       $sticker,
		string|null                                                                                                  $businessConnectionId = null,
		int|null                                                                                                     $messageThreadId = null,
		int|null                                                                                                     $directMessagesTopicId = null,
		Objects\EphemeralMessageParameters|null                                                                      $ephemeralMessageParameters = null,
		string|null                                                                                                  $emoji = null,
		bool|null                                                                                                    $disableNotification = null,
		bool|null                                                                                                    $protectContent = null,
		bool|null                                                                                                    $allowPaidBroadcast = null,
		string|null                                                                                                  $messageEffectId = null,
		Objects\SuggestedPostParameters|null                                                                         $suggestedPostParameters = null,
		Objects\ReplyParameters|null                                                                                 $replyParameters = null,
		Objects\InlineKeyboardMarkup|Objects\ReplyKeyboardMarkup|Objects\ReplyKeyboardRemove|Objects\ForceReply|null $replyMarkup = null,
	): Objects\Message
	{
		return parent::sendSticker(...func_get_args());
	}

	public function verifyUser(
		int         $userId,
		string|null $customDescription = null,
	): bool
	{
		return parent::verifyUser(...func_get_args());
	}

	public function verifyChat(
		int|string  $chatId,
		string|null $customDescription = null,
	): bool
	{
		return parent::verifyChat(...func_get_args());
	}

}
