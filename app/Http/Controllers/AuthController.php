<?php
namespace App\Http\Controllers;

use App\Models\EmpDetails;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    // public function login(Request $request)
    // {
    //     $credentials = $request->only('email', 'password');

    //     if (Auth::attempt($credentials)) {
    //         $user = Auth::user();
    //         $token = $user->createToken('react-token')->plainTextToken;

    //         return response()->json([
    //             'token' => $token,
    //             'user' => $user,
    //         ]);
    //     }

    //     return response()->json(['message' => 'Invalid credentials'], 401);
    // }

    public function login(Request $request)
    {
        $credentials = $request->only('username', 'password');
        // Get user from DB by username
        // Get user from DB by case-insensitive EMP_ID
        $user = EmpDetails::whereRaw('LOWER(Legacy_Id) = ?',
        [strtolower($credentials['username'])])->first();
        if (!$user)
        {
            return response()->json(
                ['error'=>'User not found']
                ,404);
        }
        // Manually compare plain-text passwords
        if (strcasecmp($credentials['password'], $user->Password) === 0)
        {
            // Password matched (you can return JWT token here)
            $token = JWTAuth::fromUser($user);
            return response()->json(
            ['token' => $token,
            'employee'=>
                    [
                        "Emp_Id"        => $user->Legacy_Id,
                        "Employee_Name" => $user->Emp_Name,
                        "Email"         => $user->Email_Id
                    ]
                ]
            );
        }
        return response()->json(['error' => 'Invalid credentials'], 401);
    }
}
