<?php

namespace App\Http\Controllers;

use App\Events\LoginUserEvent;
use App\Events\RealTimeEvent;
use App\Events\UserLoggedInEvent;
use App\Http\Resources\UserResource;
use App\Models\Email;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\UserToken;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use JWTAuth;
use Tymon\JWTAuth\Exceptions\JWTException;
use Log;
use Tymon\JWTAuth\Facades\JWTAuth as FacadesJWTAuth;
use Carbon\Carbon;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log as FacadesLog;
use Illuminate\Broadcasting\BroadcastException;

class AutenticateController extends Controller
{

    /**Autenticacion de usuario */
    /**
     * The function `authenticate` in PHP validates user credentials, generates a JWT token for
     * authentication, and returns user information along with the token.
     * 
     * @param Request request The `authenticate` function you provided is used to authenticate a user
     * based on the provided username and password in the request. Here's a breakdown of the parameters
     * used in the function:
     * 
     * @return The `authenticate` function is returning a JSON response containing the user's ID,
     * username, and a JWT token upon successful authentication. If the validation fails, it returns
     * the validation errors. If the authentication fails, it returns an error message indicating
     * invalid credentials. If an exception occurs during token creation, it returns an error message
     * stating that the token could not be created.
     */
    public function authenticate(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'username'  => 'required|string',
                'password' => ['required','string',
                                'min:8', // Mínimo 8 caracteres
                            ], 
            ]);
    
            if($validator->fails()){
                    return response()->json($validator->errors(),400);
            }
            
            $user = User::Where('is_deleted',false)->Where('username',$request->username)->with('Email')->first();
            if (!$user) {
                return response([
                    "success" => false,
                    "message" => "This user not exists"
                ], Response::HTTP_NOT_FOUND);
                
            }
        
            $credentials = $request->only('username', 'password');
            try {
                if (!$token = FacadesJWTAuth::attempt($credentials)) {
                    return response()->json(['error' => 'Invalid username or password'], 400);
                }
                
                if (Auth::attempt($credentials)) {
                    try{
                        FacadesLog::info("Antes de emitir evento");
                        broadcast(new UserLoggedInEvent(Auth::user()));
                        FacadesLog::info("Después de emitir evento");
                    }catch (BroadcastException $e) {
                    // Aquí controlas el error, por ejemplo, devolver respuesta o loguear
                    return response()->json([
                        'success' => false,
                        'message' => 'The event could not be notified via WebSocket. Please verify that the server is online.',
                        'error'   => $e->getMessage(),
                    ], 500);
                }
                    
                    
                }
    
                // Elimina el token anterior, si existe
                UserToken::where('user_id', $user->id)->delete();
                
                // Almacena el nuevo token en la base de datos
                UserToken::create([
                    'user_id' => $user->id,
                    'token' => $token,
                ]);

                $username = $user->username;
                $user = $user;
                $id = $user->id;
                $result = User::where('id',$id)->with('Company')->get();
                $company = UserResource::collection($result);
                return response()->json(compact('id', 'username', 'user','company','token')); 
    
            } catch (JWTException $e) {
                return response()->json(['error' => 'could_not_create_token'], 500);
            }

        } catch (\Throwable $th) {
            throw $th;
        }
        
    }

    /**Records de users */
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'      => 'required|string|max:255',
            'username'  => 'required|string|max:255|unique:users,username',
            'firstname' => 'required|string|max:255',
            'lastname'  => 'required|string|max:255',
            'role'      => 'nullable|integer',
            'password'  => 'required|string|min:6|confirmed', 
            'createdby' => 'nullable|integer', 
            'company_id'=> 'required|integer', 
            'verified'  => 'nullable|boolean',
            'email'     => 'required|email|max:255|unique:emails,email',
        ]);

        if($validator->fails()){
                return response()->json($validator->errors(),400);
        }
    
        $user = new User();
        $user->name         = $request->get('name');
        $user->username     = $request->get('username');
        $user->firstname    = $request->get('firstname');
        $user->lastname     = $request->get('lastname');
        $user->password     = Hash::make($request->get('password'));
        $user->uid          = Hash::make($request->get('name').$request->get('firstname').$request->get('lastname'));
        $user->role         = $request->get('role');
        $user->verified     = $request->has('verified') ? $request->get('verified') : true;
        $user->company_id   = Auth::user()->company_id;
        $user->createdby    = Auth::user()->id;
        $user->save();

        $email = new Email();
        $email->user_id = $user->id;
        $email->email = $request->get('email');
        $email->verificationcode = Hash::make(random_int(1,999999));
        $now = Carbon::now();
        $email->expirydate =Carbon::create($now->year, $now->month, $now->day,$now->hour,$now->minute,$now->second)->addMinutes(10);
        $email->save();

        // $token = JWTAuth::fromUser($user);

        return response()->json(compact('user'),201);
    }


    public function Logout(Request $request){
        $token = $request->bearerToken();
    
        // Buscar el token en la base de datos y lo marcar como inactivo
        $userToken = UserToken::where('token', $token)->first();        
        if ($userToken) {
            $userToken->is_active = false;
            $userToken->save();
        }

        auth()->logout();
        return response()->json([
            'res' => true,
            'success' => 'Deleted token correctly'
        ], 200);
    }
}
