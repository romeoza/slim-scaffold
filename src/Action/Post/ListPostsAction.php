<?php
declare(strict_types=1);

namespace App\Action\Post;

use App\Repository\PostRepository;
use Core\Responder\ViewResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class ListPostsAction
{
    public function __construct(
        private readonly ViewResponse   $res,
        private readonly PostRepository $posts,
    ) {}

    public function __invoke(
        ServerRequestInterface $request,
        ResponseInterface      $response,
    ): ResponseInterface {
        return $this->res->viewData($response, 'post/list.twig', [
            'posts' => $this->posts->all(),
        ]);
    }
}
