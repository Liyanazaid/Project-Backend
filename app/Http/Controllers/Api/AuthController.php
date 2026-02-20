<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;


//register login info (name,email,password)
//create from user the three info and create user token hash the password

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $request->validate([
            'name'=> 'required|string',
            'email'=> 'required|email|unique:users',
            'password' => 'required|min:6',
            'department_id' => 'nullable|exists:departments,id',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'department_id' => $request->department_id,
        ]);

        $user->assignRole('Customer');

        $token = $user->createToken ('auth_token')->plainTextToken;

        return response()->json ([
            'user'=> $user,
            'token' => $token
        ], 201);

    }

    //request login function validation
    //make if email invalid send message
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',

        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user || !Hash::check($request->password, $user->password)){
            throw ValidationException::withMessages([
                'email' => ['Invalid Email'],
            ]);
        }

        $token = $user->createToken ('auth_token')->plainTextToken;

        return response()->json([
            'user' => $user,
            'token' => $token,
        ]);
    }

    //request logout function in current access token
    //send message for logout

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logged out succesfully'
        ]);
    }

    public function user (Request $request)
    {
        return response()->json($request->user());
    }

}
