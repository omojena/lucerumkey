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
use App\Traits\PaginationTrait;

/**
 * @OA\PathItem(
 *     path="/api/v1/users"
 * )
 */
class UserController extends Controller
{
    use PaginationTrait;
    
    /**
     * @OA\Get(
     *     path="/api/v1/users/authenticated",
     *     summary="Get authenticated user",
     *     description="Returns the currently authenticated user information",
     *     tags={"Users"},
     *     security={{"Bearer": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="Authenticated user retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="user", ref="#/components/schemas/User")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Token expired, invalid, or absent",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="token_expired")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="User not found",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="user_not_found")
     *         )
     *     )
     * )
     */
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

    /**
     * @OA\Get(
     *     path="/api/v1/users",
     *     summary="Get all users",
     *     description="Returns a paginated list of users with role-based filtering",
     *     tags={"Users"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="Page number for pagination",
     *         required=false,
     *         @OA\Schema(type="integer", default=1)
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="Number of items per page",
     *         required=false,
     *         @OA\Schema(type="integer", default=15)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Users retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/User")),
     *             @OA\Property(property="current_page", type="integer", example=1),
     *             @OA\Property(property="last_page", type="integer", example=5),
     *             @OA\Property(property="per_page", type="integer", example=15),
     *             @OA\Property(property="total", type="integer", example=75)
     *         )
     *     )
     * )
     */
    public function index(Request $request) {
        $paginationParams = $this->validatePaginationParams($request);
        
        
        if(Auth::user()->role == 1 || Auth::user()->role == 3){
            $user = User::where('is_deleted',false)->with('Email')->find(Auth::user()->id);
        }elseif(Auth::user()->role == 4){
            $user = User::where('is_deleted',false)->paginate($paginationParams['per_page']);
        }elseif(Auth::user()->role == 2){
            $user = User::where('is_deleted',false)->where('company_id',Auth::user()->company_id)->paginate($paginationParams['per_page']);
        }
        
        return UserResourceController::collection($user);
            
    }

    /**
     * @OA\Post(
     *     path="/api/v1/users",
     *     summary="Create a new user",
     *     description="Creates a new user account with role-based permissions",
     *     tags={"Users"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name", "firstname", "lastname", "password", "password_confirmation", "email", "username"},
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 description="User's full name",
     *                 example="John Doe"
     *             ),
     *             @OA\Property(
     *                 property="firstname",
     *                 type="string",
     *                 description="User's first name",
     *                 example="John"
     *             ),
     *             @OA\Property(
     *                 property="lastname",
     *                 type="string",
     *                 description="User's last name",
     *                 example="Doe"
     *             ),
     *             @OA\Property(
     *                 property="role",
     *                 type="integer",
     *                 description="User role (optional)",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="password",
     *                 type="string",
     *                 description="User password (minimum 6 characters)",
     *                 example="password123"
     *             ),
     *             @OA\Property(
     *                 property="password_confirmation",
     *                 type="string",
     *                 description="Password confirmation",
     *                 example="password123"
     *             ),
     *             @OA\Property(
     *                 property="companyid",
     *                 type="integer",
     *                 description="ID of the company (optional)",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="verified",
     *                 type="boolean",
     *                 description="Whether the user is verified (optional, defaults to true)",
     *                 example=true
     *             ),
     *             @OA\Property(
     *                 property="dob",
     *                 type="string",
     *                 format="date",
     *                 description="Date of birth (optional)",
     *                 example="1990-01-01"
     *             ),
     *             @OA\Property(
     *                 property="email",
     *                 type="string",
     *                 format="email",
     *                 description="User's email address",
     *                 example="john.doe@example.com"
     *             ),
     *             @OA\Property(
     *                 property="username",
     *                 type="string",
     *                 description="Unique username",
     *                 example="john.doe"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="User created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="This user created successfully"),
     *             @OA\Property(property="id", type="integer", example=1)
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Validation errors",
     *         @OA\JsonContent(
     *             @OA\Property(property="name", type="array", @OA\Items(type="string")),
     *             @OA\Property(property="firstname", type="array", @OA\Items(type="string")),
     *             @OA\Property(property="lastname", type="array", @OA\Items(type="string")),
     *             @OA\Property(property="password", type="array", @OA\Items(type="string")),
     *             @OA\Property(property="email", type="array", @OA\Items(type="string")),
     *             @OA\Property(property="username", type="array", @OA\Items(type="string"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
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

    /**
     * @OA\Get(
     *     path="/api/v1/users/{user}",
     *     summary="Get a specific user",
     *     description="Returns the details of a specific user by ID with role-based access control",
     *     tags={"Users"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="user",
     *         in="path",
     *         description="User ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="User retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/User"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="User not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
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
     * @OA\Put(
     *     path="/api/v1/users/{user}",
     *     summary="Update a user",
     *     description="Updates an existing user with role-based permissions and validation",
     *     tags={"Users"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="user",
     *         in="path",
     *         description="ID of the user to update",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name", "firstname", "lastname", "companyid", "email", "username"},
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 description="User's full name",
     *                 example="John Doe"
     *             ),
     *             @OA\Property(
     *                 property="firstname",
     *                 type="string",
     *                 description="User's first name",
     *                 example="John"
     *             ),
     *             @OA\Property(
     *                 property="lastname",
     *                 type="string",
     *                 description="User's last name",
     *                 example="Doe"
     *             ),
     *             @OA\Property(
     *                 property="role",
     *                 type="integer",
     *                 description="User role (optional)",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="password",
     *                 type="string",
     *                 description="User password (optional)",
     *                 example="newpassword123"
     *             ),
     *             @OA\Property(
     *                 property="companyid",
     *                 type="integer",
     *                 description="ID of the company",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="verified",
     *                 type="boolean",
     *                 description="Whether the user is verified (optional)",
     *                 example=true
     *             ),
     *             @OA\Property(
     *                 property="email",
     *                 type="string",
     *                 format="email",
     *                 description="User's email address",
     *                 example="john.doe@example.com"
     *             ),
     *             @OA\Property(
     *                 property="username",
     *                 type="string",
     *                 description="Unique username",
     *                 example="john.doe"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="User updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="User updated successfully"),
     *             @OA\Property(property="id", type="integer", example=1)
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Validation errors",
     *         @OA\JsonContent(
     *             @OA\Property(property="name", type="array", @OA\Items(type="string")),
     *             @OA\Property(property="firstname", type="array", @OA\Items(type="string")),
     *             @OA\Property(property="lastname", type="array", @OA\Items(type="string")),
     *             @OA\Property(property="email", type="array", @OA\Items(type="string")),
     *             @OA\Property(property="username", type="array", @OA\Items(type="string"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized or insufficient permissions",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Not have permission to modify this user")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="User not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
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
    /**
     * @OA\Delete(
     *     path="/api/v1/users/{user}",
     *     summary="Delete a user",
     *     description="Soft deletes a user by setting is_deleted to true",
     *     tags={"Users"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="user",
     *         in="path",
     *         description="ID of the user to delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="User deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="User deleted successfully"),
     *             @OA\Property(property="id", type="integer", example=1)
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="User not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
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

    /**
     * @OA\Delete(
     *     path="/api/v1/users/{user}/soft-delete",
     *     summary="Soft delete a user",
     *     description="Soft deletes a user and removes associated tokens and emails",
     *     tags={"Users"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="user",
     *         in="path",
     *         description="ID of the user to soft delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="User soft deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="This user deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="User not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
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


    /**
     * @OA\Get(
     *     path="/api/v1/users/filter",
     *     summary="Filter users",
     *     description="Filters users based on various criteria with role-based access control",
     *     tags={"Users"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="companyId",
     *         in="query",
     *         description="Filter by company ID",
     *         required=false,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="userId",
     *         in="query",
     *         description="Filter by user ID",
     *         required=false,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="name",
     *         in="query",
     *         description="Filter by full name",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="firstname",
     *         in="query",
     *         description="Filter by first name",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="lastname",
     *         in="query",
     *         description="Filter by last name",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="username",
     *         in="query",
     *         description="Filter by username",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="uid",
     *         in="query",
     *         description="Filter by UID",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="dob",
     *         in="query",
     *         description="Filter by date of birth",
     *         required=false,
     *         @OA\Schema(type="string", format="date")
     *     ),
     *     @OA\Parameter(
     *         name="verified",
     *         in="query",
     *         description="Filter by verification status",
     *         required=false,
     *         @OA\Schema(type="boolean")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Filtered users retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/User"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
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
            $resuls = $users->where('is_deleted',false)->with('Email')->paginate($paginationParams['per_page']);
            return  UsersResource::collection($resuls);
            
        }elseif(Auth::user()->role == 2 || Auth::user()->role == 3){
            $resuls = $users->where('is_deleted',false)->with('Email')->where('company_id',Auth::user()->company_id)->paginate($paginationParams['per_page']);
            return  UsersResource::collection($resuls);
        }
    }

    /**
     * @OA\Put(
     *     path="/api/v1/users/change-password",
     *     summary="Change user password",
     *     description="Changes a user's password with old password verification",
     *     tags={"Users"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"old_password", "userid", "new_password"},
     *             @OA\Property(
     *                 property="old_password",
     *                 type="string",
     *                 description="Current password",
     *                 example="oldpassword123"
     *             ),
     *             @OA\Property(
     *                 property="userid",
     *                 type="integer",
     *                 description="User ID",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="new_password",
     *                 type="string",
     *                 description="New password",
     *                 example="newpassword123"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Password changed successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Password updated successfully.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Validation errors or incorrect current password",
     *         @OA\JsonContent(
     *             oneOf={
     *                 @OA\Schema(
     *                     @OA\Property(property="old_password", type="array", @OA\Items(type="string")),
     *                     @OA\Property(property="userid", type="array", @OA\Items(type="string")),
     *                     @OA\Property(property="new_password", type="array", @OA\Items(type="string"))
     *                 ),
     *                 @OA\Schema(
     *                     @OA\Property(property="success", type="boolean", example=false),
     *                     @OA\Property(property="message", type="string", example="The current password is incorrect.")
     *                 )
     *             }
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="User not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function changePassword(Request $request){
        try {
                $validator = Validator::make($request->all(), [
                'old_password'  => 'required',
                'userid'  => 'required',
                'new_password'  => 'required',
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
