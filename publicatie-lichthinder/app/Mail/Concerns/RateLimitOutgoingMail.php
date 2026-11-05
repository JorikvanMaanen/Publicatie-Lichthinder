<?php

namespace App\Mail\Concerns;

use Illuminate\Queue\Middleware\RateLimited;

trait RateLimitOutgoingMail
{
    public int $tries = 1000;

    /**
     * @return array<int, RateLimited>
     */
    public function middleware(): array
    {
        return [
            (new RateLimited('outbound-mail'))->releaseAfter(1),
        ];
    }
}
