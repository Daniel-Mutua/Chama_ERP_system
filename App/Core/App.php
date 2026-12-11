<?php

declare(strict_types=1);

namespace App\Core;

final class App
{
    private Router $router;

    public function __construct()
    {
        $this->router = new Router();
        $router = $this->router;

        require base_path('routes/web.php');
        require base_path('routes/api.php');
    }

    public function run(): void
    {
        $request = new Request();
        $this->router->dispatch($request);
    }
}
