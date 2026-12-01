<?php
declare(strict_types=1);

final class AuthController {
    public static function loginForm(): void {
        if (current_user()) redirect(base_url('/'));
        view('login', ['title' => 'Sign in']);
    }

    public static function login(): void {
        verify_csrf();
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        if (Auth::attempt($username, $password)) {
            Gamification::checkAndAward((int)current_user()['id']);
            flash('ok', 'Welcome back, ' . e($username) . '!');
            redirect(base_url('/'));
        }
        flash('error', 'Invalid username or password.');
        redirect(base_url('/login'));
    }

    public static function registerForm(): void {
        if (current_user()) redirect(base_url('/'));
        view('register', ['title' => 'Create account']);
    }

    public static function register(): void {
        verify_csrf();
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $email = trim((string)($_POST['email'] ?? ''));
        [$ok, $msg] = Auth::register($username, $password, $email ?: null);
        flash($ok ? 'ok' : 'error', $msg);
        redirect(base_url($ok ? '/login' : '/register'));
    }

    public static function logout(): void {
        verify_csrf();
        Auth::logout();
        redirect(base_url('/login'));
    }
}
