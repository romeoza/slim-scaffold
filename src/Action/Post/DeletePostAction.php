<?php
declare(strict_types=1);

namespace App\Action\Post;

use App\Repository\PostRepository;
use Core\Responder\ViewResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class DeletePostAction
{
    public function __construct(
        private readonly ViewResponse   $res,
        private readonly PostRepository $posts,
    ) {}

    public function __invoke(
        ServerRequestInterface $request,
        ResponseInterface      $response,
        array                  $args,
    ): ResponseInterface {
        $this->posts->delete((int)$args['id']);

        return $this->res->redirect($response, BASE_URL . '/posts', [
            'success' => 'Post deleted.',
        ]);
    }
}
