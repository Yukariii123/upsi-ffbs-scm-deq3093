<?php

namespace App\Controllers;

use App\Models\UserModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

class Auth extends BaseController
{
    public function index()
    {
        if (session('portal_user_id')) {
            return redirect()->to(site_url('overview'));
        }

        $demoAccounts = env('portal.demoAccounts', false)
            ? model(UserModel::class)->select('username, full_name, department, role')->where('is_demo', true)->orderBy('id')->findAll()
            : [];

        return view('public/login', ['page' => 'Sign in', 'demoAccounts' => $demoAccounts]);
    }

    public function login(): RedirectResponse
    {
        $key = 'portal-login-' . sha1($this->request->getIPAddress());
        if (! service('throttler')->check($key, 10, MINUTE)) {
            return redirect()->to(site_url('login'))->with('error', 'Too many sign-in attempts. Try again in a minute.');
        }

        $username = $this->request->getPost('username');
        $password = $this->request->getPost('password');
        $username = is_string($username) ? strtolower(trim($username)) : '';
        $user = $username !== '' && strlen($username) <= 64
            ? model(UserModel::class)->where('username', $username)->first()
            : null;

        if ($user !== null && is_string($password) && strlen($password) <= 1024
            && password_verify($password, $user['password_hash'])
            && (! $user['is_demo'] || env('portal.demoAccounts', false))
        ) {
            return $this->signIn($user);
        }

        return redirect()->to(site_url('login'))
            ->with('username', $username)
            ->with('error', 'The username or password is incorrect.');
    }

    public function demo(): RedirectResponse
    {
        $username = $this->request->getPost('username');
        if (! env('portal.demoAccounts', false) || ! is_string($username)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $user = model(UserModel::class)->where(['username' => $username, 'is_demo' => true])->first();
        if ($user === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->signIn($user);
    }

    public function logout(): RedirectResponse
    {
        session()->destroy();

        return redirect()->to(site_url());
    }

    private function signIn(array $user): RedirectResponse
    {
        session()->regenerate(true);
        session()->set('portal_user_id', (int) $user['id']);

        return redirect()->to(site_url('overview'));
    }
}
