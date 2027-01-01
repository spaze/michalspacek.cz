<?php
declare(strict_types = 1);

namespace MichalSpacekCz\SecurityTxtValidator\Api;

use MichalSpacekCz\Test\TestCaseRunner;
use Tester\Assert;
use Tester\TestCase;

require __DIR__ . '/../../bootstrap.php';

/** @testCase */
final class RequestErrorTest extends TestCase
{

	public function testCodesAndStatusesStayTheSame(): void
	{
		$statuses = [];
		foreach (RequestError::cases() as $error) {
			$statuses[$error->value] = $error->getHttpCode();
		}
		$expected = [
			'invalid-host' => 400,
			'forbidden' => 403,
			'unknown-address' => 404,
			'method-not-allowed' => 405,
			'too-many-requests' => 429,
			'internal-error' => 500,
			'ipv6-only' => 501,
			'being-checked' => 503,
			'checked-recently' => 503,
		];
		Assert::same($expected, $statuses);
	}

}

TestCaseRunner::run(RequestErrorTest::class);
