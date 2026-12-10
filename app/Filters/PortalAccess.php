<?php

namespace App\Filters;

use App\Models\UserModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class PortalAccess implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $id = session('portal_user_id');
        $user = $id ? model(UserModel::class)->find($id) : null;
        if ($user === null || ($user['is_demo'] && ! env('portal.demoAccounts', false))
            || ! in_array($user['role'], ['User', 'Administrator'], true)
        ) {
            session()->remove('portal_user_id');

            return redirect()->to(site_url('login'));
        }
        if ($arguments && ! in_array($user['role'], $arguments, true)) {
            return service('response')->setStatusCode(403)->setBody('Your role does not allow this action.');
        }

        unset($user['password_hash']);
        service('renderer')->setVar('user', $user);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        $response->noCache();
    }
}
