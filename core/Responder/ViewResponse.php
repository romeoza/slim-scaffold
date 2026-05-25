<?php


namespace Core\Responder;


use Core\Utils\FlashMessage;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Routing\RouteContext;
use Slim\Views\Twig;

class ViewResponse
{
    private Twig $twig;

    public function __construct(Twig $t)
    {
        $this->twig = $t;
    }

    /**
     * @desc Redirect to URL. Use ->getURLforRoute() to get URl for named route
     * @param ResponseInterface $response
     * @param string $URL
     * @param array $flash
     * @return ResponseInterface
     */
    public function redirect(
        ResponseInterface $response,
        string $URL,
        array $flash = []
    ): ResponseInterface
    {
        if(!empty($flash)) FlashMessage::put($flash);
        return $response->withHeader('Location', $URL);
    }

    public function view(ResponseInterface $response, string $view, array $flash = []){
        if(!empty($flash)) FlashMessage::put($flash);
        return $this->twig->render($response,$view);
    }

    public function viewData(ResponseInterface $response, string $view, array $viewData, array $flash = []){
        if(!empty($flash)) FlashMessage::put($flash);
        return $this->twig->render($response,$view, $viewData);
    }

    public function json(ResponseInterface $response, array $data): ResponseInterface {
        $response->withHeader('Content-Type','application/json');
        $response->getBody()->write( (string)json_encode($data) );
        return $response;
    }

    public function getURLforRoute(ServerRequestInterface $request, string $namedRoute): string {
        $rp = RouteContext::fromRequest($request)->getRouteParser();
        return $rp->urlFor($namedRoute);
    }

    public function getURLforRouteWithParams(ServerRequestInterface $request, string $namedRoute, array $params): string {
        $rp = RouteContext::fromRequest($request)->getRouteParser();
        return $rp->urlFor($namedRoute, $params);
    }

}