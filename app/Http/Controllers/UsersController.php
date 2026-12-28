<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateUserByAdminRequest;
use App\Models\User;
use App\Models\RegisteredModels;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;


class UsersController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function get_user(Request $request, $id)
    {
        $user = User::where ('id', $id)->get();
        $request->session()->regenerate();
        return  response()->json([
            'status' => 200,
            'user' => $user
        ]);
    }

    /**
     * Show the form for finding name and surname user.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function find($find)
    {
        $user = User::where();
    }

    public function short_update(UpdateUserByAdminRequest $request, $id)
    {
        $request->target()->update($request->validated());

        return $id;
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);
        // Only the account owner may change the password here.
        abort_unless($user->is($request->user()), 403);

        $request->validate([
            'imie' => ['required', 'string', 'max:255'],
            'nazwisko' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'rokur' => ['required', 'integer', 'between:1900,' . $this->maxYear()],
            'miasto' => ['required', 'string', 'max:255'],
            'klub' => ['nullable', 'string', 'max:255'],
            'isteacher' => ['nullable', 'boolean'],
        ]);

        // `admin` and `idopiekuna` are deliberately not accepted from the request.
        Auth::user()->update([
            'imie' => $request->imie,
            'nazwisko' => $request->nazwisko,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'miasto' => $request->miasto,
            'rokur' => $request->rokur,
            'klub' => $request->klub,
            'data' => Carbon::now()->toDateTimeString(),
            'isteacher' => $request->input('isteacher', $user->isteacher),
        ]);
               
        $request->session()->regenerate(); 
 
        return response()->noContent();
    }

    public function change_teacher(Request $request, $id)
    {
        $user = User::findOrFail($id);
        Gate::authorize('actAs', $user);
        $data = $request->validate(['isteacher' => ['required', 'boolean']]);

        $user->update($data);

        return 'isteacher ' . $id;
    }

    public function add_learner(Request $request, $id)
    {
        $guardian = User::findOrFail($id);
        Gate::authorize('actAs', $guardian);

        $request->validate([
            'imie' => ['required', 'string', 'max:255'],
            'nazwisko' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'rokur' => ['required', 'integer', 'between:1900,' . $this->maxYear()],
            'miasto' => ['required', 'string', 'max:255'],
            'status' => ['nullable', 'integer', Rule::in([0, 2])],
        ]);

        $existing = User::where('email', $request->email)->first();

        if ($existing) {
            $matches = strcasecmp(trim($existing->imie), trim($request->imie)) === 0
                && strcasecmp(trim($existing->nazwisko), trim($request->nazwisko)) === 0
                && (int) $existing->rokur === (int) $request->rokur;

            if (!$matches) {
                throw ValidationException::withMessages([
                    'email' => ['Adres email jest zarejestrowany na kogoś innego, nie może być użyty ponownie.'],
                ]);
            }

            $hasOwnLogin = (string) $existing->password !== '' || (int) $existing->admin !== 0;

            if ($hasOwnLogin && ! $request->user()->isAdmin()) {
                throw ValidationException::withMessages([
                    'email' => ['Ta osoba ma własne konto. O przypisanie jej jako ucznia poproś organizatora.'],
                ]);
            }

            $existing->update(['idopiekuna' => $guardian->id]);
            return $existing->id;
        }

        $learner = User::create([
            'imie' => $request->imie,
            'nazwisko' => $request->nazwisko,
            'email' => $request->email,
            'password' => "",
            'miasto' => $request->miasto,
            'rokur' => $request->rokur,
            'klub' => $request->klub,
            'idopiekuna' => $guardian->id,
            'data' => Carbon::now()->toDateTimeString(),
            'status' => $request->input('status', 0),
        ]);

        $last_id = $learner->id;
        return $last_id;
    }

    public function get_learners(Request $request, $id)
    {
        Gate::authorize('actAs', User::findOrFail($id));

        return response()->json([
            'status' => 200,
            'learners' => User::where('idopiekuna', $id)->get(),
        ]);
    }

    public function delete_learner(Request $request, $id)
    {
        $learner = User::findOrFail($id);
        Gate::authorize('manageLearner', $learner);

        if (! RegisteredModels::where('users_id', $learner->id)->exists()) {
            $learner->delete();
        }

        return response()->noContent();
    }

    public function update_learner(Request $request, $id)
    {

        $learner = User::findOrFail($id);
        Gate::authorize('manageLearner', $learner);

        $request->validate([
            'imie' => ['required', 'string', 'max:255'],
            'nazwisko' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($learner->id)],
            'rokur' => ['required', 'integer', 'between:1900,' . $this->maxYear()],
            'idopiekuna' => ['sometimes', 'integer', 'exists:users,id'],
            'miasto' => ['required', 'string', 'max:255'],
            'status' => ['nullable', 'integer'],
        ]);

        // A guardian cannot hand the learner over to somebody else.
        $guardianId = $request->user()->isAdmin()
            ? $request->input('idopiekuna', $learner->idopiekuna)
            : $learner->idopiekuna;

        $learner->update([
            'imie' => $request->imie,
            'nazwisko' => $request->nazwisko,
            'rokur' => $request->rokur,
            'miasto' => $request->miasto,
            'klub' => $request->klub,
            'data' => Carbon::now()->toDateTimeString(),
            'idopiekuna' => $guardianId,
            'status' => $request->input('status', $learner->status),
        ]);
        if ($request->status != 2)
            $learner->update(['email' => $request->email]);
        return $id;
    }

    //Geting users with registered models
    public function get_users_with_registered_models(Request $request, $find)
    {
        $list = User::where('users.nazwisko', 'like', '%' . addcslashes($find, '%_\\') . '%')
            ->orderBy('users.nazwisko', 'asc')
            ->orderBy('users.imie', 'asc')
            ->orderBy('users.data', 'desc')
            ->get();
        return response()->json([
            'status' => 200,
            'users' => $list
        ]);
    }
}
