<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\House;
use App\Models\User;
use App\Providers\RouteServiceProvider;
use App\Services\Resident\ResidentService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function __construct(
        private ResidentService $residentService
    ) {}

    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        //小文字や前後の空白つきで入力されても受け付ける
        $request->merge(['invite_code' => strtoupper(trim((string) $request->string('invite_code')))]);

        $house = House::where('invite_code', $request->invite_code)->first();

        $request->validate([
            'invite_code' => ['required', 'string', function ($attribute, $value, $fail) use ($house) {
                //コードの間違いと期限切れでは対処が違うため、メッセージを分ける
                if (! $house) {
                    $fail(__('app.invite.invalid'));
                } elseif ($house->inviteCodeExpired()) {
                    $fail(__('app.invite.expired'));
                }
            }],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ], [], [
            'invite_code' => __('app.invite.label'),
        ]);

        //アカウントと住民データを同時に作成する（片方だけ作成された状態にならないようにする）
        $user = DB::transaction(function () use ($request, $house) {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                //招待コードを発行したハウスに所属させる
                'house_id' => $house->id,
            ]);
            $this->residentService->createForUser($user);

            return $user;
        });

        event(new Registered($user));

        Auth::login($user);

        return redirect(RouteServiceProvider::HOME);
    }
}
