<?php

namespace App\Http\Controllers;

use App\Models\Email;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use JWTAuth;
use Tymon\JWTAuth\Exceptions\JWTException;
use Log;
use Tymon\JWTAuth\Facades\JWTAuth as FacadesJWTAuth;
use Carbon\Carbon;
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
            $user = User::where('is_deleted',false)->find(Auth::user()->id);
            return $user;
        }elseif(Auth::user()->role == 4){
            $user = User::where('is_deleted',false)->get();
        return $user;    
        }
        $user = User::where('is_deleted',false)->where('company_id',Auth::user()->company_id)->get();
        return $user;
    }

    /**
     * Create a new user
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
                'name'      => 'required|string|max:255',
                'username'  => 'required|string|max:255|unique:users,username',
                'firstname' => 'required|string|max:255',
                'lastname'  => 'required|string|max:255',
                'role'      => 'nullable|integer',
                'password'  => 'required|string|min:6|confirmed', 
                'createdby' => 'nullable|integer', 
                'company_id'=> 'nullable|integer', 
                'verified'  => 'nullable|boolean',
                'email'     => 'required|email|max:255|unique:emails,email',
        ]);

        if($validator->fails()){
                return response()->json($validator->errors(),400);
        }
        if(Auth::user()->role == 4){
            $user = new User();
            $user->name         = $request->get('name');
            $user->username     = $request->get('username');
            $user->firstname    = $request->get('firstname');
            $user->lastname     = $request->get('lastname');
            $user->password     = Hash::make($request->get('password'));
            $user->uid          = Hash::make($request->get('name').$request->get('firstname').$request->get('lastname'));
            $user->role         = $request->get('role');
            $user->verified     = $request->has('verified') ? $request->get('verified') : true;
            if(Auth::user()->role == 2 || Auth::user()->role == 4 )
            {
            $user->company_id   = $request->has('company_id') ? $request->get('company_id') : null;
            $user->createdby    = Auth::user()->id;
            }
            $user->save();

            return response()->json([
                "success" => true,
                "msg" => "This user created successfully",
                "id" => $user->id
            ], 201);
        }else{
            $user = new User();
            $user->name         = $request->get('name');
            $user->username     = $request->get('username');
            $user->firstname    = $request->get('firstname');
            $user->lastname     = $request->get('lastname');
            $user->password     = Hash::make($request->get('password'));
            $user->uid          = Hash::make($request->get('name').$request->get('firstname').$request->get('lastname'));
            $user->role         = $request->get('role');
            $user->verified     = $request->has('verified') ? $request->get('verified') : true;
            if(Auth::user()->role == 2)
            {
                $user->company_id   = Auth::user()->company_id;
                $user->createdby    = Auth::user()->id;
            }
            $user->save();
            return response()->json([
                "success" => true,
                "msg" => "This user created successfully",
                "id" => $user->id
            ], 201);
        }

    }

    public function show(Request $request)
    {
        if(Auth::user()->role == 1 || Auth::user()->role == 3){
            $user = User::where('is_deleted',false)->find(Auth::user()->id);
            return $user;
        }else{
            $user = User::where('is_deleted',false)->find($request->user);
            return $user;
        }        
    }

    /**
     * Updates the user
     */
    public function update(Request $request)
    {
        $user = User::findorfail($request->user);
        $validator = Validator::make($request->all(), [
            'name'      => 'required|string|max:255',
            'username'  => 'required|string|max:255|unique:users,username,'.$user->id,
            'firstname' => 'required|string|max:255',
            'lastname'  => 'required|string|max:255',
            'role'      => 'nullable|integer',
            'createdby' => 'nullable|integer', 
            'company_id'=> 'required|integer', 
            'verified'  => 'nullable|boolean',
            'email'     => 'required|email|max:255|unique:emails,email,'.$user->id,
    ]);

    if($validator->fails()){
            return response()->json($validator->errors(),400);
    }
        if(Auth::user()->role == 2)
        {
            $user = User::where('is_deleted',false)->where('company_id',Auth::user()->company_id)->findorfail($request->user);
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
                    $user->password         = Hash::make($request->get('password'));
                    $user->uid              = Hash::make($request->get('name').$request->get('firstname').$request->get('lastname'));
                    $user->role             = $request->get('role');
                    $user->verified         = $request->has('verified') ? $request->get('verified') : true;
                    $user->company_id       = Auth::user()->company_id;
                    $user->lastupdatedby    = Auth::user()->id;
                    $user->save();
                    return response()->json([
                        "success" => true,
                        "msg" => "This user updated successfully",
                        "id" => $user->id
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
                    $user->password         = Hash::make($request->get('password'));
                    $user->uid              = Hash::make($request->get('name').$request->get('firstname').$request->get('lastname'));
                    $user->role             = $request->get('role');
                    $user->verified         = $request->has('verified') ? $request->get('verified') : true;
                    $user->company_id       = Auth::user()->company_id;
                    $user->lastupdatedby    = Auth::user()->id;
                    $user->save();
                    return response()->json([
                        "success" => true,
                        "msg" => "This user updated successfully",
                        "id" => $user->id
                    ], 200);
                }
            
        }else
        { 
            $user = User::where('is_deleted',false)->where('company_id', Auth::user()->company_id)->find($request->user);
            $user->name         = $request->get('name');
            $user->username     = $request->get('username');
            $user->firstname    = $request->get('firstname');
            $user->lastname     = $request->get('lastname');
            $user->password     = Hash::make($request->get('password'));
            $user->uid          = Hash::make($request->get('name').$request->get('firstname').$request->get('lastname'));
            $user->role         = $request->get('role');
            $user->verified     = $request->has('verified') ? $request->get('verified') : true;
            $user->company_id   = $request->has('company_id') ? $request->get('company_id') : null;
            $user->lastupdatedby    = Auth::user()->id;
            $user->save();
            return response()->json([
                "success" => true,
                "msg" => "This user updated successfully",
                "id" => $user->id
            ], 200);
        }
    }

    /**
     * Delete a user
     */
    public function destroy(Request $request)
    {
        $user = User::findorfail($request->user);
        $user->is_deleted = true;
        $user->save();

        return response()->json([
            "success" => true,
            "msg" => "This user deleted successfully"
        ], 200);
    }
}
