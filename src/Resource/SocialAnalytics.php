<?php

declare(strict_types=1);

namespace JamFrame\Resource;

use JamFrame\RequestOptions;

/**
 * What the workspace's posts gained (impressions or views, reach, likes,
 * comments, shares, saves, clicks, engagement). A metric is `null` when the
 * platforms in scope don't report it.
 *
 * @phpstan-import-type SocialAnalyticsParams from \JamFrame\Types
 * @phpstan-import-type SocialAnalyticsOverview from \JamFrame\Types
 * @phpstan-import-type SocialAnalyticsDaily from \JamFrame\Types
 * @phpstan-import-type SocialAnalyticsInsights from \JamFrame\Types
 */
final class SocialAnalytics extends Resource
{
    /**
     * `GET /social/analytics/overview`: totals for the range, the period before, and the change in percent.
     *
     * @param SocialAnalyticsParams $params
     * @return SocialAnalyticsOverview
     */
    public function overview(array $params = [], ?RequestOptions $options = null): array
    {
        /** @var SocialAnalyticsOverview */
        return $this->report('overview', $params, $options);
    }

    /**
     * `GET /social/analytics/daily`: one row per day, oldest first.
     *
     * @param SocialAnalyticsParams $params
     * @return SocialAnalyticsDaily
     */
    public function daily(array $params = [], ?RequestOptions $options = null): array
    {
        /** @var SocialAnalyticsDaily */
        return $this->report('daily', $params, $options);
    }

    /**
     * `GET /social/analytics/insights`: the top posts, the best weekday and hour to post, and each platform.
     *
     * @param SocialAnalyticsParams $params
     * @return SocialAnalyticsInsights
     */
    public function insights(array $params = [], ?RequestOptions $options = null): array
    {
        /** @var SocialAnalyticsInsights */
        return $this->report('insights', $params, $options);
    }

    /**
     * @param SocialAnalyticsParams $params
     */
    private function report(string $report, array $params, ?RequestOptions $options): mixed
    {
        $query = [
            'from' => $params['from'] ?? null,
            'to' => $params['to'] ?? null,
            'platform' => self::commaList($params['platform'] ?? null),
            'accountId' => self::commaList($params['accountId'] ?? null),
        ];
        return $this->call('GET', '/social/analytics/' . $report, query: $query, options: $options);
    }

    /**
     * @param string|list<string>|null $value
     */
    private static function commaList(string|array|null $value): ?string
    {
        return is_array($value) ? implode(',', $value) : $value;
    }
}
