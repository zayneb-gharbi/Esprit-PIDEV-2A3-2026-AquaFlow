<?php
namespace App\Controllers;

// Controller.php : controller de base (workshop). render() assemble la page dans le layout de l'espace
abstract class Controller
{
    /** Cle de la page courante (lien actif du sidebar) */
    protected string $page = 'signin';

    /** Titre affiche dans <title> */
    protected string $title = 'Aqua Flow';

    /** Afficher sidebar + header + footer ? (false pour la page de connexion) */
    protected bool $withNav = true;

    /**
     * Espace d'affichage = dossier de app/Views/ :
     *   'frontend' : visiteur, citoyen, plombier
     *   'backend'  : administrateur
     */
    protected string $office = 'frontend';

    /** Espace correspondant au role connecte (pages communes : accueil, profil, historique perso) */
    protected function officeForSession(): string
    {
        return ($_SESSION['role'] ?? '') === 'A' ? 'backend' : 'frontend';
    }

    /**
     * Rend une vue (app/Views/{office}/pages/{view}.php) dans le layout de l'espace.
     *
     * @param string      $view         nom de la vue (sans .php) dans Views/{office}/pages
     * @param array       $data         variables envoyees a la vue
     * @param string|null $scriptsView  vue de scripts specifiques (sans .php), optionnelle
     */
    protected function render(string $view, array $data = [], ?string $scriptsView = null): void
    {
        $content      = $this->capture($this->pageFile($view), $data);
        $extraScripts = $scriptsView
            ? $this->capture($this->pageFile($scriptsView), $data)
            : '';

        if (array_key_exists('title', $data)) {
            $this->title = (string) $data['title'];
        }

        $title       = $this->title;
        $currentPage = $this->page;
        $withNav     = $this->withNav;

        $navPendingCount = 0;
        if ($this->withNav && $this->office === 'backend') {
            require_once __DIR__ . '/UtilisateurC.php';
            try {
                $navPendingCount = count((new UtilisateurC())->getUtilisateursEnAttente());
            } catch (\Throwable $e) {
                $navPendingCount = 0;
            }
        }

        require_once __DIR__ . '/../Views/' . $this->office . '/layout.php';
    }

    /**
     * Fichier d'une vue : d'abord dans l'espace courant, sinon dans frontend/pages
     * (pages communes aux deux espaces : profil, modification du profil, historique personnel).
     */
    private function pageFile(string $view): string
    {
        $views = __DIR__ . '/../Views/';
        $file  = $views . $this->office . '/pages/' . $view . '.php';
        return is_file($file) ? $file : $views . 'frontend/pages/' . $view . '.php';
    }

    /** Execute une vue et renvoie son HTML dans une variable */
    private function capture(string $file, array $data): string
    {
        extract($data);
        ob_start();
        require $file;
        return ob_get_clean();
    }
}
