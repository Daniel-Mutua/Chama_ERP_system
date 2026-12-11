<?php

declare(strict_types=1);

namespace App\Core;

final class View
{
    public static function render(string $template, array $data = [], ?string $layout = 'layouts/app'): void
    {
        $view = view_path($template . '.php');

        if (!is_file($view)) {
            Response::abort(500, 'View not found: ' . $template);
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $view;
        $content = ob_get_clean();

        if ($layout === null) {
            echo $content;

            return;
        }

        $layoutFile = view_path($layout . '.php');

        if (!is_file($layoutFile)) {
            Response::abort(500, 'Layout not found: ' . $layout);
        }

        require $layoutFile;
    }
}
