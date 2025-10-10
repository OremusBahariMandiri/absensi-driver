<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Foundation\Auth\RegistersUsers;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class RegisterController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Register Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles the registration of new users as well as their
    | validation and creation. By default this controller uses a trait to
    | provide this functionality without requiring any additional code.
    |
    */

    use RegistersUsers;

    /**
     * Where to redirect users after registration.
     *
     * @var string
     */
    protected $redirectTo = '/home';

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest');
    }

    /**
     * Get a validator for an incoming registration request.
     *
     * @param  array  $data
     * @return \Illuminate\Contracts\Validation\Validator
     */
    protected function validator(array $data)
    {
        return Validator::make($data, [
            'nrk_kry' => ['required', 'string', 'max:20', 'unique:a01_dm_user'],
            'nama_kry' => ['required', 'string', 'max:100'],
            'departemen_kry' => ['required', 'string', 'max:50'],
            'jabatan_kry' => ['required', 'string', 'max:50'],
            'wilker_kry' => ['required', 'string', 'max:50'],
            'role' => ['required', 'string', 'in:admin,driver'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
    }

    /**
     * Generate a unique ID code for the user.
     *
     * @return string
     */
    protected function generateIdKode()
    {
        // Get the last user ID
        $lastUser = User::orderBy('id_kode', 'desc')->first();

        if (!$lastUser) {
            return 'USR001'; // First user
        }

        // Extract the numeric part
        $lastId = $lastUser->id_kode;
        $numericPart = intval(substr($lastId, 3));

        // Generate new ID
        $newNumeric = $numericPart + 1;
        return 'USR' . str_pad($newNumeric, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Create a new user instance after a valid registration.
     *
     * @param  array  $data
     * @return \App\Models\User
     */
    protected function create(array $data)
    {
        $idKode = $this->generateIdKode();
        $currentUser = auth()->user() ? auth()->user()->id_kode : 'system';

        return User::create([
            'id_kode' => $idKode,
            'nrk_kry' => $data['nrk_kry'],
            'nama_kry' => $data['nama_kry'],
            'departemen_kry' => $data['departemen_kry'],
            'jabatan_kry' => $data['jabatan_kry'],
            'wilker_kry' => $data['wilker_kry'],
            'password_kry' => $data['password'], // The model will hash this automatically
            'role' => $data['role'],
            'created_by' => $currentUser,
            'updated_by' => $currentUser,
        ]);
    }
}