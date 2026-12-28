<?php
/**
 * Moteur de vues très simple : un fichier PHP par vue, encapsulé dans un layout.
 */
declare(strict_types=1);

namespace App\Core;

final class View
{
    /**
     * @param string $view   chemin relatif dans app/Views sans extension (ex. « ventes/index »)
     * @param array  $data   variables transmises à la vue ET au layout
     * @param string $layout « app » (application), « auth » (connexion) ou « print » (reçu / rapport imprimable)
     */
    public static function render(string $view, array $data = [], string $layout = 'app'): void
    {
        $file = APP_PATH . '/Views/' . str_replace('.', '/', $view) . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("Vue introuvable : {$view}");
        }
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        $content = (string) ob_get_clean();

        $layoutFile = APP_PATH . '/Views/layouts/' . $layout . '.php';
        require $layoutFile;
    }
}
