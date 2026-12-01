<?php
declare(strict_types=1);

final class View
{
    /** Titre de page défini par un template via « $title = '…'; ». */
    private static ?string $title = null;

    public static function render(string $template, array $vars = [], ?string $layout = 'layout'): string
    {
        $content = self::partial($template, $vars);
        if ($layout === null) {
            return $content;
        }
        $layoutVars = $vars + ['content' => $content];
        $layoutVars['title'] = self::$title ?? ($vars['title'] ?? null);
        return self::partial($layout, $layoutVars);
    }

    public static function partial(string $template, array $vars = []): string
    {
        $file = APP_ROOT . '/templates/' . $template . '.php';
        if (!is_file($file)) {
            throw new RuntimeException('Template introuvable : ' . $template);
        }
        extract($vars, EXTR_SKIP);
        ob_start();
        try {
            include $file;
        } catch (Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        if (isset($title) && is_string($title) && !array_key_exists('title', $vars)) {
            self::$title = $title;
        }
        return (string) ob_get_clean();
    }
}
