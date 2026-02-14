<?php

namespace App\Services;

use App\Mail\OtpMail;
use App\Models\Otp;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class AuthService
{
    public function register(object $request): User
    {
        $user = User::create([
            'uuid' => Str::uuid(),
            'name' => $request->name,
            'email' => $request->email,
            'password' => $request->password,
        ]);

        // Send Verification Code
        $this->otp($user);

        return $user;
    }

    public function login(object $request): ?User
    {
        $user = User::where('email', $request->email)->first();
        if ($user && Hash::check($request->password, $user->password)) {
            return $user;
        }

        return null;
    }

    public function otp(User $user, string $type = 'verification'): Otp
    {
        // check for spam and throttle
        $tries = 3; // maximum tries allowed in 30 minutes
        $time = Carbon::now()->subMinutes(30);

        $count = Otp::where([
            'user_id' => $user->id,
            'type' => $type,
            'active' => 1
        ])->where('created_at', '>=', $time)->count();

        if ($count >= $tries) {
            abort(422, __('app.otp_too_many_request'));
        }

        $code = random_int(100000, 999999);
        $otp = Otp::create([
            'user_id' => $user->id,
            'type' => $type,
            'code' => $code,
            'active' => 1
        ]);

        // Send Mail from otpmail file in mail folder this will be queued and sent by the queue worker and the email will be sent to the user's email address with the OTP code and the user's name in the email body. The OtpMail class will handle the formatting of the email and the queuing of the email for sending.
        Mail::to($user)->send(new OtpMail($user, $otp));

        return $otp;
    }

    public function verify(User $user, object $request): User
    {
        $otp = Otp::where([
            'user_id' => $user->id,
            'code' => $request->otp,
            'active' => 1,
            'type' => 'verification'
        ])->first();

        if (!$otp) {
            abort(422, __('app.invalid_otp'));
        }

        // Update
        $user->email_verified_at = Carbon::now();
        $user->update();

        $otp->active = 0;
        $otp->updated_at = Carbon::now();
        $otp->update();

        return $user;
    }

    public function getUserByEmail(string $email): User
    {
        return User::where('email', $email)->first();
    }

    public function resetPassword(User $user, object $request): User
    {
        // check otp
        $otp = Otp::where([
            'user_id' => $user->id,
            'code' => $request->otp,
            'active' => 1,
            'type' => 'password-reset'
        ])->first();
        // if otp is not valid or not found return error(validate the otp code and check if it is active and of type password-reset and belongs to the user)
        if (!$otp) {
            abort(422, __('app.invalid_otp'));
        }

        // Update
        $user->password = $request->password;
        $user->updated_at = Carbon::now();
        $user->update();

        // Deactivate OTP
        $otp->active = 0;
        $otp->updated_at = Carbon::now();
        $otp->update();

        return $user;
    }
}
