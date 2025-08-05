<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Http\Resources\UserResourceController;
use App\Http\Resources\UsersResource;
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
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;

class UserController extends Controller
{
    
    /**obtener usuarios */
    public function getAuthenticatedUser()
    {
        try {
        if (!$user = JWTAuth::parseToken()->authenticate()) {
            return response()->json(['user_not_found'], 404);
        }
        } catch (Tymon\JWTAuth\Exceptions\TokenExpiredException $e) {
                return response()->json(['token_expired'], $e->getStatusCode());
        } catch (Tymon\JWTAuth\Exceptions\TokenInvalidException $e) {
                return response()->json(['token_invalid'], $e->getStatusCode());
        } catch (Tymon\JWTAuth\Exceptions\JWTException $e) {
                return response()->json(['token_absent'], $e->getStatusCode());
        }
        return response()->json(compact('user'));
    }

    public function index()
    {
        
        if(Auth::user()->role == 1 || Auth::user()->role == 3){
            $user = User::where('is_deleted',false)->with('Email')->find(Auth::user()->id);
        }elseif(Auth::user()->role == 4){
            $user = User::where('is_deleted',false)->get();
        }elseif(Auth::user()->role == 2){
            $user = User::where('is_deleted',false)->where('company_id',Auth::user()->company_id)->get();
        }
        
        return UserResourceController::collection($user);
            
    }

    /**
     * Create a new user
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
                'name'      => 'required|string|max:255',
                'firstname' => 'required|string|max:255',
                'lastname'  => 'required|string|max:255',
                'role'      => 'nullable|integer',
                'password'  => 'required|string|min:6|confirmed', 
                'createdby' => 'nullable|integer', 
                'companyid' => 'nullable|integer', 
                'verified'  => 'nullable|boolean',
                'dob'       => 'nullable',
                'email'     => 'required|email|max:255|unique:emails,email',
                'username'  => ['required','string',
                                    /*aqui la validacion es para que los nombres sean unicos para un mismo id del studio o sea para un mismo estudio 
                                    no se puede repetir ese nombre*/
                                    function ($attribute, $value, $fail) use ($request) {
                                        $existing = User::where('username', $value)
                                                        ->where('is_deleted', false)
                                                        ->first();
                                        
                                        if ($existing) {
                                            $fail('The username has already been taken.');
                                        }
                                    },
                                ],
        ]);

        if($validator->fails()){
                return response()->json($validator->errors(),400);
        }
        if(Auth::user()->role == 4){
            $user = new User();
            $email = new Email();
            $user->name         = $request->get('name');
            $user->username     = $request->get('username');
            $user->firstname    = $request->get('firstname');
            $user->lastname     = $request->get('lastname');
            $user->dob          = $request->get('dob');
            $user->password     = Hash::make($request->get('password'));
            $user->uid          = Hash::make($request->get('name').$request->get('firstname').$request->get('lastname'));
            $user->role         = $request->get('role');
            $user->verified     = $request->has('verified') ? $request->get('verified') : true;
            if(Auth::user()->role == 2 || Auth::user()->role == 4 )
            {
            $user->company_id   = $request->has('companyid') ? $request->get('companyid') : null;
            $user->createdby    = Auth::user()->id;
            }
            $user->save();
            $email->user_id     = $user->id;
            $email->email       = $request->get('email');
            $email->verified    = $request->has('verified') ? $request->verified  : false;
            $email->confirmed   = $request->has('confirmed') ? $request->confirmed : false;
            $email->createdby   = Auth::user()->id;
            $email->save();

            return response()->json([
                "success" => true,
                "message" => "This user created successfully",
                "id" => $user->id
            ], 201);
        }else{
            $user = new User();
            $email= new Email();
            $user->name         = $request->get('name');
            $user->username     = $request->get('username');
            $user->firstname    = $request->get('firstname');
            $user->lastname     = $request->get('lastname');
            $user->password     = Hash::make($request->get('password'));
            $user->uid          = Hash::make($request->get('name').$request->get('firstname').$request->get('lastname'));
            $user->role         = $request->get('role');
            $user->dob          = $request->get('dob');
            $user->verified     = $request->has('verified') ? $request->get('verified') : true;
            if(Auth::user()->role == 2)
            {
                $user->company_id   = Auth::user()->company_id;
                $user->createdby    = Auth::user()->id;
            }
            $user->save();
            $email->user_id     = $user->id;
            $email->email       = $request->get('email');
            $email->verified    = $request->has('verified') ? $request->verified  : false;
            $email->confirmed   = $request->has('confirmed') ? $request->confirmed : false;
            $email->createdby   = Auth::user()->id;
            $email->save();


            return response()->json([
                "success" => true,
                "message" => "This user created successfully",
                "id" => $user->id
            ], 201);
        }

    }

    public function show(Request $request)
    {
        if(Auth::user()->role == 1 || Auth::user()->role == 3){
            $user = User::where('is_deleted',false)->with('Email')->find(Auth::user()->id);
            $email = Email::where('is_deleted',false)->where('user_id',Auth::user()->id)->first();
            return  UserResourceController::collection([$user]);
        }else{
            $user = User::where('is_deleted',false)->with('Email')->find($request->user);
            $email = Email::where('is_deleted',false)->where('user_id',$request->user)->first();
            return UserResourceController::collection([$user]);
        }        
    }

    /**
     * Updates the user
     */
    public function update(Request $request)
    {
        $user = User::findorfail($request->user);
        $email = Email::where('is_deleted',false)->where('user_id',$request->user)->first();

        $validator = Validator::make($request->all(), [
            'name'      => 'required|string|max:255',
            //'username'  => 'required|string|max:255|unique:users,username,'.$user->id,
            'firstname' => 'required|string|max:255',
            'lastname'  => 'required|string|max:255',
            'role'      => 'nullable|integer',
            'password'  => 'nullable',
            'createdby' => 'nullable|integer', 
            'companyid' => 'required|integer', 
            'verified'  => 'nullable|boolean',
            //'email'     => 'required|email|max:255|unique:emails,email,' . ($email ? $email->id : 'NULL') . ',user_id',
            'email'              => ['required','email',
                                    /*aqui la validacion es para que los nombres sean unicos para un mismo id del studio o sea para un mismo estudio 
                                    no se puede repetir ese nombre*/
                                    function ($attribute, $value, $fail) use ($request) {
                                        $existing = Email::where('email', $value)
                                                        ->where('user_id', '!=', $request->user)
                                                        ->where('is_deleted', false)
                                                        ->first();
                                        
                                        if ($existing) {
                                            $fail('The email has already been taken.');
                                        }
                                    },
                                ],    
            'username'          => ['required','string',
                                    /*aqui la validacion es para que los nombres sean unicos para un mismo id del studio o sea para un mismo estudio 
                                    no se puede repetir ese nombre*/
                                    function ($attribute, $value, $fail) use ($request) {
                                        $existing = User::where('username', $value)
                                                        ->where('id', '!=', $request->user)
                                                        ->where('is_deleted', false)
                                                        ->first();
                                        
                                        if ($existing) {
                                            $fail('The username has already been taken.');
                                        }
                                    },
                                ],    
    ]);

        if($validator->fails()){
                return response()->json($validator->errors(),400);
        }

        if (!$email) {
        // Si no existe, crea un nuevo registro de email.
            $email = new Email();
            $email->user_id     = $user->id;
            $email->email       = $request->get('email');
            $email->verified    = $request->has('verified') ? $request->verified  : false;
            $email->confirmed   = $request->has('confirmed') ? $request->confirmed : false;
            $email->createdby   = Auth::user()->id;
            $email->save();
        }
        if(Auth::user()->role == 2)
        {
            $user = User::where('is_deleted',false)->where('companyid',Auth::user()->company_id)->findorfail($request->user);
                if($user->role == 4){
                    return response()->json([
                        "success" => false,
                        "message" => 'Not have permission to modify this user',   
                    ], 401);
                }else{
                    $user->name             = $request->get('name');
                    $user->username         = $request->get('username');
                    $user->firstname        = $request->get('firstname');
                    $user->lastname         = $request->get('lastname');
                    $user->password         = $request->has('password') ? $request->password : $user->password;
                    $user->uid              = Hash::make($request->get('name').$request->get('firstname').$request->get('lastname'));
                    $user->role             = $request->get('role');
                    $user->verified         = $request->has('verified') ? $request->get('verified') : true;
                    $user->company_id       = Auth::user()->company_id;
                    $user->lastupdatedby    = Auth::user()->id;
                    $user->save();

                    $email->user_id     = $user->id;
                    $email->email       = $request->get('email');
                    $email->verified    = $request->has('verified') ? $request->verified  : false;
                    $email->confirmed   = $request->has('confirmed') ? $request->confirmed : false;
                    $email->createdby   = Auth::user()->id;
                    $email->save();

                    return response()->json([
                        "success" => true,
                        "message" => "This user updated successfully",
                        "id" => $user->id,
                        
                    ], 200);
                }
            
        }elseif(Auth::user()->role == 1 || Auth::user()->role == 3)
        {
            $user = User::where('is_deleted',false)->findorfail(Auth::user()->id);

                if($user->role == 4 || $user->role == 2 ){
                    return response()->json([
                        "success" => false,
                        "message" => 'Not have permission to modify this user',   
                    ], 401);
                }else{
                    $user->name             = $request->get('name');
                    $user->username         = $request->get('username');
                    $user->firstname        = $request->get('firstname');
                    $user->lastname         = $request->get('lastname');
                    $user->password         = $request->has('password') ? $request->password : $user->password;
                    $user->uid              = Hash::make($request->get('name').$request->get('firstname').$request->get('lastname'));
                    $user->role             = $request->get('role');
                    $user->verified         = $request->has('verified') ? $request->get('verified') : true;
                    $user->company_id       = Auth::user()->company_id;
                    $user->lastupdatedby    = Auth::user()->id;
                    $user->save();
                  
                    $email->user_id     = $user->id;
                    $email->email       = $request->get('email');
                    $email->verified    = $request->has('verified') ? $request->verified  : false;
                    $email->confirmed   = $request->has('confirmed') ? $request->confirmed : false;
                    $email->createdby   = Auth::user()->id;
                    $email->save();

                    return response()->json([
                        "success" => true,
                        "message" => "This user updated successfully",
                        "id" => $user->id,
                        
                    ], 200);
                }
            
        }else
        { 
            $user = User::where('is_deleted',false)->where('company_id', Auth::user()->company_id)->find($request->user);
        
            $user->name         = $request->get('name');
            $user->username     = $request->get('username');
            $user->firstname    = $request->get('firstname');
            $user->lastname     = $request->get('lastname');
            $user->password     = $request->has('password') ? $request->password : $user->password;
            $user->uid          = Hash::make($request->get('name').$request->get('firstname').$request->get('lastname'));
            $user->role         = $request->get('role');
            $user->verified     = $request->has('verified') ? $request->get('verified') : true;
            $user->company_id   = $request->has('companyid') ? $request->get('companyid') : null;
            $user->lastupdatedby    = Auth::user()->id;
            $user->save();

            
            $email->user_id     = $user->id;
            $email->email       = $request->get('email');
            $email->verified    = $request->has('verified') ? $request->verified  : false;
            $email->confirmed   = $request->has('confirmed') ? $request->confirmed : false;
            $email->createdby   = Auth::user()->id;
            $email->save();

            return response()->json([
                "success" => true,
                "message" => "This user updated successfully",
                "id" => $user->id,
            ], 200);
        }
    }

    /**
     * Delete a user
     */
    public function destroy(Request $request)
    {
        try {
            $user = User::findorfail($request->user);
            $user->delete();           

            return response()->json([
                "success" => true,
                "message " => "This user deleted successfully"
            ], 200);
        } catch (\Throwable $th) {
            throw $th;
        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                "message" => "This model not found."
            ], Response::HTTP_NOT_FOUND);
        }
    }

    public function destroysof(Request $request)
    {
        try {
            $user = User::findorfail($request->user);
            $token = UserToken::Where('user_id',$request->user)->first();
            $email = Email::Where('user_id',$request->user)->first();
            if($token){
                $token->delete();
            }
            if ($email) {
                $email->delete();
            }
            $user->is_deleted = true;
            $user->save();          

            return response()->json([
                "success" => true,
                "message " => "This user deleted successfully"
            ], 200);
        } catch (\Throwable $th) {
            throw $th;
        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                "message" => "This model not found."
            ], Response::HTTP_NOT_FOUND);
        }
    }


    public function filterUser(Request $request){
        $users = User::query();

        if ($request->filled('companyId')) {
            $users->where('company_id',$request->companyId);
        }
        if ($request->filled('userId')) {
            $users->where('id',$request->userId);
        }
        if ($request->filled('name')) {
            $users->where('name',$request->name);
        }
        if ($request->filled('firstname')) {
            $users->where('firstname',$request->firstname);
        }
        if ($request->filled('lastname')) {
            $users->where('lastname',$request->lastname);
        }
        if ($request->filled('username')) {
            $users->where('username',$request->username);
        }
        if ($request->filled('uid')) {
            $users->where('uid',$request->uid);
        }
        if ($request->filled('dob')) {
            $users->where('dob',$request->dob);
        }
        if ($request->filled('verified')) {
            $users->where('verified',$request->verified);
        }
        
        if(Auth::user()->role == 1 ){
            $resuls = $users->where('is_deleted',false)->with('Email')->findOrFail(Auth::user()->id);           
            return  UsersResource::collection(collect([$resuls]));    
        }elseif(Auth::user()->role == 4){
            $resuls = $users->where('is_deleted',false)->with('Email')->get();
            return  UsersResource::collection($resuls);
            
        }elseif(Auth::user()->role == 2 || Auth::user()->role == 3){
            $resuls = $users->where('is_deleted',false)->with('Email')->where('company_id',Auth::user()->company_id)->get();
            return  UsersResource::collection($resuls);
        }
    }

    public function changePassword(Request $request){
        try {
                $validator = Validator::make($request->all(), [
                'old_password'  => 'required',
                'userid'        => 'required',
                'new_password' => [
                                    'required',
                                    'string',
                                    'min:8',
                                    'regex:/[A-Z]/',
                                    'regex:/[a-z]/',
                                    'regex:/[0-9]/',
                                    'regex:/[!@#$%^&*(),.?":{}|<>]/',
                                    
                                ],
            ]);

            
            if($validator->fails()){
                return response()->json($validator->errors(),400);
            }
            

            $user = User::find($request->userid);
            if (!Hash::check($request->get('old_password'), $user->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'The current password is incorrect.'
                ], 400);
            } else {
                $user->password = Hash::make($request->get('new_password'));
                $user->save();

                return response()->json([
                    'success' => true,
                    'message' => 'Password updated successfully.'
                ]);
            }
            
        } catch (\Throwable $th) {
            throw $th;
        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                "message" => "This model not found."
            ], Response::HTTP_NOT_FOUND);
        }
        

    }
}
