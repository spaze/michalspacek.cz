<?php
/** @noinspection PhpUnhandledExceptionInspection */
declare(strict_types = 1);

namespace MichalSpacekCz\SecurityTxtValidator\Api;

use MichalSpacekCz\SecurityTxtValidator\SecurityTxtValidator;
use MichalSpacekCz\ShouldNotHappenException;
use MichalSpacekCz\Test\TestCaseRunner;
use ReflectionClass;
use Spaze\SecurityTxt\Fetcher\Exceptions\SecurityTxtCannotOpenUrlExtensionNotLoadedException;
use Spaze\SecurityTxt\Fetcher\Exceptions\SecurityTxtFetcherException;
use Spaze\SecurityTxt\Fetcher\Exceptions\SecurityTxtNotFoundException;
use Tester\Assert;
use Tester\TestCase;
use Uri\WhatWg\Url;

require __DIR__ . '/../../bootstrap.php';

/** @testCase */
final class FetchErrorCodesTest extends TestCase
{

	public function __construct(
		private readonly FetchErrorCodes $fetchErrorCodes,
	) {
	}


	public function testEveryHostFailureHasItsOwnCode(): void
	{
		$codes = new ReflectionClass(FetchErrorCodes::class)->getConstant('CODES');
		$ours = new ReflectionClass(SecurityTxtValidator::class)->getConstant('NOT_THE_HOSTS_RESPONSE');
		assert(is_array($codes) && is_array($ours));
		$decided = [...array_keys($codes), ...$ours, SecurityTxtNotFoundException::class];
		sort($decided);
		Assert::same($this->getFetcherExceptions(), $decided, 'A fetcher exception is missing in the codes, or the codes name one that no longer exists');
		$unique = [];
		foreach ($codes as $code) {
			assert(is_string($code));
			Assert::match('~^[a-z0-9]+(-[a-z0-9]+)*$~', $code);
			$unique[$code] = true;
		}
		Assert::count(count($codes), $unique);
	}


	public function testGetCodeOfAFailureThatIsOurs(): void
	{
		Assert::exception(function (): void {
			$this->fetchErrorCodes->getCode(new SecurityTxtCannotOpenUrlExtensionNotLoadedException(new Url('https://example.com/')));
		}, ShouldNotHappenException::class);
	}


	/**
	 * @return list<string>
	 */
	private function getFetcherExceptions(): array
	{
		$files = glob(__DIR__ . '/../../../vendor/spaze/security-txt/src/Fetcher/Exceptions/*.php');
		if ($files === false || $files === []) {
			throw new ShouldNotHappenException('Cannot read the fetcher exceptions directory');
		}
		$exceptions = [];
		foreach ($files as $file) {
			$class = 'Spaze\SecurityTxt\Fetcher\Exceptions\\' . basename($file, '.php');
			if (is_subclass_of($class, SecurityTxtFetcherException::class) && !new ReflectionClass($class)->isAbstract()) {
				$exceptions[] = $class;
			}
		}
		return $exceptions;
	}

}

TestCaseRunner::run(FetchErrorCodesTest::class);
