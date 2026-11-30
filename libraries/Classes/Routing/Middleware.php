<?php

namespace Libraries\Classes\Routing;

use Libraries\Classes\ViewBase;

abstract class Middleware extends ViewBase
{
    abstract public function Handle(): bool;

    public function OnDeny(): void
    {
        http_response_code(403);
        $this->view(
            "ErrorPage",
            [
                "msg" => "Oops, you're not allowed to view this page!",
                "code" => "403"
            ]
        );

        exit;
    }
}
