<?php
/** @noinspection PhpUnhandledExceptionInspection */
declare(strict_types = 1);

namespace MichalSpacekCz\SecurityTxtValidator\Api;

use MichalSpacekCz\ShouldNotHappenException;
use MichalSpacekCz\Test\TestCaseRunner;
use ReflectionClass;
use Spaze\SecurityTxt\Violations\SecurityTxtNoContact;
use Spaze\SecurityTxt\Violations\SecurityTxtSpecViolation;
use Tester\Assert;
use Tester\TestCase;

require __DIR__ . '/../../bootstrap.php';

/** @testCase */
final class IssueCodesTest extends TestCase
{

	public function __construct(
		private readonly IssueCodes $issueCodes,
	) {
	}


	public function testGetCode(): void
	{
		Assert::same('no-contact', $this->issueCodes->getCode(new SecurityTxtNoContact()));
	}


	public function testEveryViolationHasItsOwnCode(): void
	{
		$codes = new ReflectionClass(IssueCodes::class)->getConstant('CODES');
		assert(is_array($codes));
		Assert::same($this->getViolations(), array_keys($codes), 'A violation is missing in the codes, or the codes name one that no longer exists');
		$unique = [];
		foreach ($codes as $code) {
			assert(is_string($code));
			Assert::match('~^[a-z0-9]+(-[a-z0-9]+)*$~', $code);
			$unique[$code] = true;
		}
		Assert::count(count($codes), $unique);
	}


	/**
	 * @return list<string>
	 */
	private function getViolations(): array
	{
		$files = glob(__DIR__ . '/../../../vendor/spaze/security-txt/src/Violations/*.php');
		if ($files === false || $files === []) {
			throw new ShouldNotHappenException('Cannot read the violations directory');
		}
		$violations = [];
		foreach ($files as $file) {
			$class = 'Spaze\SecurityTxt\Violations\\' . basename($file, '.php');
			if (is_subclass_of($class, SecurityTxtSpecViolation::class) && !new ReflectionClass($class)->isAbstract()) {
				$violations[] = $class;
			}
		}
		return $violations;
	}

}

TestCaseRunner::run(IssueCodesTest::class);
