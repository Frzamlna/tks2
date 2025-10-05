<?php

namespace App\Http\Controllers;

use App\Models\User;
use Goutte\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use GuzzleHttp\Client as GuzzleClient;

class LoginController extends Controller
{
    public function login()
    {
        return view('login');
    }

    public function authenticate(Request $request)
    {
        $credentials = $request->validate([
            'nim' => 'required',
            'password' => 'required'
        ]);

        if (
            $credentials['nim'] === env('ADMIN_USERNAME') &&
            $credentials['password'] === env('ADMIN_PASSWORD')
        ) {
            $user = User::where('nim', $credentials['nim'])->first();
            Auth::login($user);
            return redirect()->route('index');
        }

        if (app()->environment('local')) {
            $user = User::firstOrCreate(
                ['nim' => $credentials['nim']],
                ['name' => 'Local Test User']
            );

            Auth::login($user);
            return redirect()->route('index');
        }

        $cl = new Client();
        $cl->setServerParameter('HTTP_USER_AGENT', 'Notes App - Praktikum Keamanan Informasi');

        $cr = $cl->request('GET', 'https://siam.ub.ac.id/');
        $form = $cr->filter('form')->form([
            'username' => $credentials['nim'],
            'password' => $credentials['password']
        ]);

        $cr = $cl->submit($form, [
            'username' => $credentials['nim'],
            'password' => $credentials['password']
        ]);

        $cek = $cr->filter('small.error-code')->each(fn ($result) => $result->text());

        if (isset($cek[0])) {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['login' => 'NIM atau Password salah.']);
        }

        $data = $cr->filter('div[class="bio-info"] > div')->each(fn ($result) => $result->text());

        $user_data = [
            'nim' => $data[0],
            'name' => $data[1],
        ];

        $user = User::firstOrCreate(['nim' => $user_data['nim']], $user_data);

        Auth::login($user);
        return redirect()->route('index');
    }


    public function logout()
    {
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();
        return redirect()->route('login');
    }
}
