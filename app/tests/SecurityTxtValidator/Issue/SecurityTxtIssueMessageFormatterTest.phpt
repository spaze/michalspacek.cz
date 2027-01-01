<?php
/** @noinspection PhpUnhandledExceptionInspection */
declare(strict_types = 1);

namespace MichalSpacekCz\SecurityTxtValidator\Issue;

use MichalSpacekCz\SecurityTxtValidator\Issue\SecurityTxtIssueMessageFormatter;
use MichalSpacekCz\Test\TestCaseRunner;
use Tester\Assert;
use Tester\TestCase;

require __DIR__ . '/../../bootstrap.php';

/** @testCase */
final class SecurityTxtIssueMessageFormatterTest extends TestCase
{

	public function __construct(
		private readonly SecurityTxtIssueMessageFormatter $issueMessageFormatter,
	) {
	}


	public function testFormat(): void
	{
		$expected = 'foo <code>FOO</code> bar <code>BAR</code> baz %d waldo';
		Assert::same($expected, $this->issueMessageFormatter->format('foo %s bar %s baz %d waldo', ['FOO', 'BAR'])->render());
	}


	public function testFormatKeepsTheSpacesInAValue(): void
	{
		$expected = "The line (<code>\u{A0}Contact:\u{A0} x</code>) is wrong";
		Assert::same($expected, $this->issueMessageFormatter->format('The line (%s) is wrong', [' Contact:  x'])->render());
	}


	public function testFormatShowsLookalikeAndInvisibleCharacters(): void
	{
		$expected = 'Field <code>C%D0%BEntact</code> is not <code>%C2%A0Contact</code>';
		Assert::same($expected, $this->issueMessageFormatter->format('Field %s is not %s', ["C\u{43E}ntact", "\u{A0}Contact"])->render());
	}

}

TestCaseRunner::run(SecurityTxtIssueMessageFormatterTest::class);
