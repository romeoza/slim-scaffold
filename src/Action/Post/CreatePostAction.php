<?php
declare(strict_types=1);

namespace App\Action\Post;

use App\Repository\PostRepository;
use Core\Http\RequestValidator;
use Core\Responder\ViewResponse;
use Delight\Auth\Auth;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class CreatePostAction
{
    public function __construct(
        private readonly ViewResponse   $res,
        private readonly PostRepository $posts,
        private readonly Auth           $auth,
    ) {}

    public function showForm(
        ServerRequestInterface $request,
        ResponseInterface      $response,
    ): ResponseInterface {
        return $this->res->view($response, 'post/form.twig');
    }

    public function handle(
        ServerRequestInterface $request,
        ResponseInterface      $response,
    ): ResponseInterface {
        $body = (array)$request->getParsedBody();

        $result = RequestValidator::validate($body, [
            'title'   => [['required'], ['lengthMax', 200]],
            'content' => [['required']],
        ], [
            'title'   => 'Title',
            'content' => 'Content',
        ]);

        if ($result->isFail()) {
            return $this->res->viewData($response, 'post/form.twig', [
                'errors' => $result->errors(),
                'input'  => $body,
            ]);
        }

        $this->posts->create(
            title:   $body['title'],
            content: $body['content'],
            userId:  (int)$this->auth->getUserId(),
        );

        return $this->res->redirect($response, BASE_URL . '/posts', [
            'success' => 'Post created.',
        ]);
    }
}
