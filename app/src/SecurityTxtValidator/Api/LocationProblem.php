<?php
declare(strict_types = 1);

namespace MichalSpacekCz\SecurityTxtValidator\Api;

use MichalSpacekCz\ShouldNotHappenException;
use Nette\Http\IResponse;

/**
 * Why there's no usable file at one of the two locations.
 */
enum LocationProblem: string
{

	case NotFound = 'not-found';
	case HtmlPage = 'html-page';
	case TooLong = 'too-long';
	case HttpError = 'http-error';


	/**
	 * @throws ShouldNotHappenException
	 */
	public static function fromResponse(int $httpCode, bool $isHtmlPage, bool $isTooLong): self
	{
		return match (true) {
			$httpCode === IResponse::S404_NotFound, $httpCode === IResponse::S410_Gone => self::NotFound,
			$httpCode >= 400 => self::HttpError,
			$isHtmlPage => self::HtmlPage,
			$isTooLong => self::TooLong,
			default => throw new ShouldNotHappenException("No reason why there's no file, the HTTP code is {$httpCode}"),
		};
	}


	/**
	 * Whether the host has no file there, as opposed to one that can't be read.
	 */
	public function isFileMissing(): bool
	{
		return $this === self::NotFound || $this === self::HtmlPage;
	}


	public function getDescription(): string
	{
		return match ($this) {
			self::NotFound => "There's nothing at the address.",
			self::HtmlPage => "There's a web page instead of the file.",
			self::TooLong => "The file is too long.",
			self::HttpError => 'The request ended with some other HTTP error.',
		};
	}

}
