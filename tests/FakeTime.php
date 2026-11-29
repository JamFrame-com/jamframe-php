<?php

declare(strict_types=1);

namespace JamFrame\Tests;

/** A clock that only moves when the client sleeps. */
final class FakeTime
{
    public float $now = 1_000_000.0;
    /** @var list<float> */
    public array $sleeps = [];

    public function sleep(float $seconds): void
    {
        $this->sleeps[] = $seconds;
        $this->now += $seconds;
    }

    public function now(): float
    {
        return $this->now;
    }
}
