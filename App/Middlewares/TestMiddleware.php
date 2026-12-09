<?php

namespace App\Middlewares;

use Framework\Classes\Routing\Middleware;

class TestMiddleware extends Middleware
{
    public function Handle(): bool
    {
        return true;
    }
}
