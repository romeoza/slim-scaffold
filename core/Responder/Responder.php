<?php


namespace Core\Responder;


use Core\Adapters\Service;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

class Responder
{
    protected ViewResponse $respond;

    public function __construct(ViewResponse $vr)
    {
        $this->respond = $vr;
    }

    public function action(
        ServerRequestInterface $request,
        ResponseInterface $response,
        string $path,
        Service $service,
        string $callback,
        string $successMsg,
        array $pathParams
    ): ResponseInterface {
        $p = $service->{$callback}();
        if (is_bool($p)){
            $flash = ['success' => $successMsg];
        } else {
            $flash = ['error' => $p];
        }
        if (empty($pathParams)){
            $URL = $this->respond->getURLforRoute($request, $path);
        } else {
            $URL = $this->respond->getURLforRouteWithParams($request, $path, $pathParams);
        }

        return $this->respond->redirect($response,$URL, $flash);
    }

}