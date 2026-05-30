<?php
declare(strict_types=1);

namespace TonBooks\Core;

use Psr\Http\Message\ResponseInterface;

/**
 * Renderizador de views PHP puras.
 * Recebe template relativo à pasta /app/Views + array de dados.
 * Usa extract() para expor as variáveis ao template.
 */
final class Renderer
{
    public function __construct(
        private readonly string $viewsPath
    ) {}

    /**
     * Renderiza um template PHP dentro do layout base.
     *
     * @param ResponseInterface $response Resposta Slim para escrever o HTML
     * @param string $template Template relativo a /app/Views (ex: 'store/index.php')
     * @param array<string, mixed> $data Dados passados para a view
     */
    public function render(
        ResponseInterface $response,
        string $template,
        array $data = [],
        string $layout = 'layout.php'
    ): ResponseInterface {
        $data['template'] = $this->viewsPath . '/' . $template;

        $html = $this->renderTemplate($this->viewsPath . '/' . $layout, $data);

        $response->getBody()->write($html);

        return $response->withHeader('Content-Type', 'text/html; charset=UTF-8');
    }

    /**
     * Renderiza um template sem layout (para partials ou respostas parciais).
     *
     * @param array<string, mixed> $data
     */
    public function renderPartial(string $template, array $data = []): string
    {
        return $this->renderTemplate($this->viewsPath . '/' . $template, $data);
    }

    /** @param array<string, mixed> $data */
    private function renderTemplate(string $path, array $data): string
    {
        extract($data, EXTR_SKIP);

        ob_start();
        include $path;
        return (string) ob_get_clean();
    }
}
