<?php

namespace Source\Controllers;

use Fluxor\Core\Controller;
use Fluxor\Core\Http\Request;
use Fluxor\Core\Http\Response;
use App\Core\Auth;
use App\Core\Input;
use App\Core\ORMHelper;
use App\Core\RateLimiter;
use Source\Models\User;

class AuthController extends Controller
{
    private const LOGIN_WINDOW = 900;
    private const LOGIN_LIMIT_PER_ACCOUNT = 5;
    private const LOGIN_LIMIT_PER_IP = 50;

    public function showLogin(Request $request)
    {
        if (Auth::check()) {
            return Response::redirect('/');
        }

        return Response::view('auth/login', [
            'title' => 'Login',
            'csrf_token' => Auth::csrfToken(),
            'redirect' => Auth::localRedirect($request->input('redirect'))
        ]);
    }

    public function login(Request $request)
    {
        if (!Auth::validateCsrf($request->input('csrf_token'))) {
            return Response::error('Invalid CSRF token', 419);
        }

        $email = Input::string($request, 'email');
        $password = Input::string($request, 'password');
        $remember = (bool) $request->input('remember');
        $redirect = Auth::localRedirect($request->input('redirect'));

        $ip = $request->getClientIp();
        $accountKey = 'login|' . mb_strtolower($email) . '|' . $ip;
        $ipKey = 'login|' . $ip;

        $wait = max(
            RateLimiter::retryAfter($accountKey, self::LOGIN_LIMIT_PER_ACCOUNT),
            RateLimiter::retryAfter($ipKey, self::LOGIN_LIMIT_PER_IP)
        );
        if ($wait > 0) {
            return Response::error('Too many login attempts. Please try again later.', 429)
                ->header('Retry-After', (string) $wait);
        }

        $user = ORMHelper::findOneBy(User::class, 'email', $email);
        if (!$user) {
            // Spend the same time as a real check, so timing does not reveal accounts.
            password_hash('unknown account', PASSWORD_DEFAULT);
        }

        if (!$user || !password_verify($password, $user->getPassword())) {
            RateLimiter::hit($accountKey, self::LOGIN_WINDOW);
            RateLimiter::hit($ipKey, self::LOGIN_WINDOW);
            return Response::error('Invalid credentials', 401);
        }

        $credentials = [
            'user_id' => $user->getId(),
            'email' => $user->getEmail(),
            'name' => $user->getName(),
            'role' => $user->getRole()
        ];

        RateLimiter::clear($accountKey);
        Auth::login($credentials, $remember);

        return Response::success(['redirect' => $redirect], 'Login successful');
    }

    public function showRegister()
    {
        if (Auth::check()) {
            return Response::redirect('/');
        }

        return Response::view('auth/register', [
            'title' => 'Register',
            'csrf_token' => Auth::csrfToken()
        ]);
    }

    public function register(Request $request)
    {
        if (!Auth::validateCsrf($request->input('csrf_token'))) {
            return Response::error('Invalid CSRF token', 419);
        }

        $name = Input::string($request, 'name');
        $email = Input::string($request, 'email');
        $password = Input::string($request, 'password');
        $remember = (bool) $request->input('remember');

        if ($name === '' || $email === '' || $password === '') {
            return Response::error('Name, email and password are required', 422);
        }

        if (mb_strlen($name) > 100) {
            return Response::error('Name must have at most 100 characters', 422);
        }

        if (strlen($email) > 255 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return Response::error('Invalid email address', 422);
        }

        // bcrypt ignores everything after 72 bytes.
        if (mb_strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
            return Response::error('Password must have at least 8 characters and at most 72 bytes', 422);
        }

        $existingUser = ORMHelper::findOneBy(User::class, 'email', $email);

        if ($existingUser) {
            return Response::error('User already exists', 409);
        }

        $user = new User();
        $user->setName($name);
        $user->setEmail($email);
        $user->setPassword(password_hash($password, PASSWORD_DEFAULT));

        $manager = ORMHelper::getManager();
        $manager->persist($user);
        $manager->run();

        $credentials = [
            'user_id' => $user->getId(),
            'email' => $user->getEmail(),
            'name' => $user->getName(),
            'role' => $user->getRole()
        ];

        Auth::login($credentials, $remember);

        return Response::success(['redirect' => '/'], 'Registration successful', 201);
    }

    public function logout()
    {
        Auth::logout();
        return Response::redirect('/');
    }
}