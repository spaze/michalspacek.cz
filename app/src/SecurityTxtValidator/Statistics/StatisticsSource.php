<?php
declare(strict_types = 1);

namespace MichalSpacekCz\SecurityTxtValidator\Statistics;

/**
 * Where the request for a check came from. Each version of the API has its own source.
 *
 * What a file says is counted only for the source that had it fetched, not for those that got the stored result later.
 */
enum StatisticsSource: string
{

	case Web = 'web';
	case ApiV1 = 'api-v1';

}
