<?php

namespace Source\Controllers;

use Fluxor\Core\Controller;
use Fluxor\Core\Http\Request;
use Fluxor\Core\Http\Response;
use App\Core\Auth;
use App\Core\Input;
use App\Core\ORMHelper;
use Source\Models\Post;

class PostController extends Controller
{
    public function index()
    {
        $user = Auth::requireAuth();

        $posts = ORMHelper::findAllBy(Post::class, 'userId', $user['user_id']);

        return Response::view('posts/index', [
            'title' => 'My Posts',
            'posts' => $posts,
            'user' => $user,
            'csrf_token' => Auth::csrfToken(),
        ]);
    }

    public function show(Request $request)
    {
        $user = Auth::requireAuth();
        $id = $request->param('id');

        $post = ORMHelper::findOneBy(Post::class, 'id', $id);

        if (!$post || $post->getUserId() !== $user['user_id']) {
            return Response::view('errors/404', [
                'title' => 'Post Not Found',
                'message' => 'The post you are looking for does not exist or you do not have permission to view it.',
            ], 404);
        }

        return Response::view('posts/show', [
            'title' => $post->getTitle(),
            'post' => $post,
            'user' => $user,
            'csrf_token' => Auth::csrfToken(),
        ]);
    }

    public function create()
    {
        $user = Auth::requireAuth();

        return Response::view('posts/create', [
            'title' => 'Create Post',
            'user' => $user,
            'csrf_token' => Auth::csrfToken(),
        ]);
    }

    public function store(Request $request)
    {
        $user = Auth::requireAuth();

        if (!Auth::validateCsrf($request->input('csrf_token'))) {
            return Response::error('Invalid CSRF token', 419);
        }

        $title = Input::string($request, 'title');
        $content = Input::string($request, 'content');

        if (empty($title) || empty($content)) {
            return Response::error('Title and content are required', 400);
        }

        if (self::isTooLong($title, $content)) {
            return Response::error('Title must have at most 255 characters and content at most 65535 bytes', 422);
        }

        $post = new Post($title, $content, $user['user_id']);

        $manager = ORMHelper::getManager();
        $manager->persist($post);
        $manager->run();

        return Response::success(['redirect' => '/posts'], 'Post created successfully', 201);
    }

    public function edit(Request $request)
    {
        $user = Auth::requireAuth();
        $id = $request->param('id');

        $post = ORMHelper::findOneBy(Post::class, 'id', $id);

        if (!$post || $post->getUserId() !== $user['user_id']) {
            return Response::view('errors/404', [
                'title' => 'Post Not Found',
                'message' => 'The post you are trying to edit does not exist or you do not have permission to edit it.',
            ], 404);
        }

        return Response::view('posts/edit', [
            'title' => 'Edit Post',
            'post' => $post,
            'user' => $user,
            'csrf_token' => Auth::csrfToken(),
        ]);
    }

    public function update(Request $request)
    {
        $user = Auth::requireAuth();
        $id = $request->param('id');

        if (!Auth::validateCsrf($request->input('csrf_token'))) {
            return Response::error('Invalid CSRF token', 419);
        }

        $post = ORMHelper::findOneBy(Post::class, 'id', $id);

        if (!$post || $post->getUserId() !== $user['user_id']) {
            return Response::error('Post not found', 404);
        }

        $title = Input::string($request, 'title');
        $content = Input::string($request, 'content');

        if (empty($title) || empty($content)) {
            return Response::error('Title and content are required', 400);
        }

        if (self::isTooLong($title, $content)) {
            return Response::error('Title must have at most 255 characters and content at most 65535 bytes', 422);
        }

        $post->setTitle($title);
        $post->setContent($content);

        $manager = ORMHelper::getManager();
        $manager->persist($post);
        $manager->run();

        return Response::success(['redirect' => "/posts/{$id}"], 'Post updated successfully');
    }

    public function delete(Request $request)
    {
        $user = Auth::requireAuth();
        $id = $request->param('id');

        if (!Auth::validateCsrf($request->input('csrf_token'))) {
            return Response::error('Invalid CSRF token', 419);
        }

        $post = ORMHelper::findOneBy(Post::class, 'id', $id);

        if (!$post || $post->getUserId() !== $user['user_id']) {
            return Response::error('Post not found', 404);
        }

        $manager = ORMHelper::getManager();
        $manager->delete($post);
        $manager->run();

        return Response::success(['redirect' => '/posts'], 'Post deleted successfully');
    }

    /**
     * Whether the values exceed what the MySQL columns hold.
     */
    private static function isTooLong(string $title, string $content): bool
    {
        return mb_strlen($title) > 255 || strlen($content) > 65535;
    }
}
