<?php

namespace Source\Controllers;

use Fluxor\Core\Controller;
use Fluxor\Core\Http\Request;
use Fluxor\Core\Http\Response;
use App\Core\Auth;
use App\Core\Input;
use App\Core\ORMHelper;
use Source\Models\User;

class AuthController extends Controller
{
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

        $user = ORMHelper::findOneBy(User::class, 'email', $email);

        if (!$user || !password_verify($password, $user->getPassword())) {
            return Response::error('Invalid credentials', 401);
        }

        $credentials = [
            'user_id' => $user->getId(),
            'email' => $user->getEmail(),
            'name' => $user->getName(),
            'role' => $user->getRole()
        ];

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