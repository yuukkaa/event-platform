<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthApiController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $lastname = $request->input('lastname');
        $registrationCode = $request->input('registration_code');

        if (!$lastname || !$registrationCode) {
            return response()->json(['message' => 'Invalid login'], 401);
        }

        $attendee = Attendee::where('lastname', $lastname)
            ->where('registration_code', $registrationCode)
            ->first();

        if (!$attendee) {
            return response()->json(['message' => 'Invalid login'], 401);
        }

        $token = md5($attendee->username);
        $attendee->update(['login_token' => $token]);

        return response()->json([
            'firstname' => $attendee->firstname,
            'lastname' => $attendee->lastname,
            'username' => $attendee->username,
            'email' => $attendee->email,
            'token' => $token,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->query('token');

        if (!$token) {
            return response()->json(['message' => 'Invalid token'], 401);
        }

        $attendee = Attendee::where('login_token', $token)->first();

        if (!$attendee) {
            return response()->json(['message' => 'Invalid token'], 401);
        }

        $attendee->update(['login_token' => null]);

        return response()->json(['message' => 'Logout success']);
    }
}