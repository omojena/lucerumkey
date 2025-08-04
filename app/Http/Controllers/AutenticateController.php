<?php

namespace App\Http\Controllers;

/**
 * @OA\PathItem(path="/api/v1/auth")
 */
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
use App\Traits\PaginationTrait;

class AutenticateController extends Controller
{
    use PaginationTrait;

    /**
     * @OA\Post(
     *     path="/api/v1/auth/login",
     *     summary="Authenticate user",
     *     description="Authenticates a user with username and password, generates JWT token, and triggers WebSocket events",
     *     tags={"Authentication"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"username", "password"},
     *             @OA\Property(
     *                 property="username",
     *                 type="string",
     *                 description="User's username",
     *                 example="john.doe"
     *             ),
     *             @OA\Property(
     *                 property="password",
     *                 type="string",
     *                 description="User's password",
     *                 example="password123"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="User authenticated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="user", type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="username", type="string", example="john.doe"),
     *                 @OA\Property(property="email", type="object",
     *                     @OA\Property(property="email", type="string", example="john.doe@example.com")
     *                 )
     *             ),
     *             @OA\Property(property="token", type="string", example="eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9..."),
     *             @OA\Property(property="message", type="string", example="Login successful")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Validation errors or invalid credentials",
     *         @OA\JsonContent(
     *             oneOf={
     *                 @OA\Schema(
     *                     @OA\Property(property="username", type="array", @OA\Items(type="string")),
     *                     @OA\Property(property="password", type="array", @OA\Items(type="string"))
     *                 ),
     *                 @OA\Schema(
     *                     @OA\Property(property="error", type="string", example="invalid_credentials")
     *                 )
     *             }
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="User not found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="This user not exists")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="WebSocket event error",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="The event could not be notified via WebSocket. Please verify that the server is online."),
     *             @OA\Property(property="error", type="string")
     *         )
     *     )
     * )
     */
    public function authenticate(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'username'  => 'required|string',
                'password'  => 'required|string',  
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
                    return response()->json(['error' => 'invalid_credentials'], 400);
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
                $result = User::where('id',$id)->with('Company')->paginate($paginationParams['per_page']);
                $company = UserResource::collection($result);
                return response()->json(compact('id', 'username', 'user','company','token')); 
    
            } catch (JWTException $e) {
                return response()->json(['error' => 'could_not_create_token'], 500);
            }

        } catch (\Throwable $th) {
            throw $th;
        }
        
    }

    /**
     * @OA\Post(
     *     path="/api/v1/auth/register",
     *     summary="Register a new user",
     *     description="Creates a new user account with email verification",
     *     tags={"Authentication"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name", "username", "firstname", "lastname", "password", "password_confirmation", "company_id", "email"},
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 description="User's full name",
     *                 example="John Doe"
     *             ),
     *             @OA\Property(
     *                 property="username",
     *                 type="string",
     *                 description="Unique username",
     *                 example="john.doe"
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
     *                 property="company_id",
     *                 type="integer",
     *                 description="ID of the company",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="verified",
     *                 type="boolean",
     *                 description="Whether the user is verified (optional, defaults to true)",
     *                 example=true
     *             ),
     *             @OA\Property(
     *                 property="email",
     *                 type="string",
     *                 format="email",
     *                 description="User's email address",
     *                 example="john.doe@example.com"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="User registered successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="user", type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="name", type="string", example="John Doe"),
     *                 @OA\Property(property="username", type="string", example="john.doe"),
     *                 @OA\Property(property="firstname", type="string", example="John"),
     *                 @OA\Property(property="lastname", type="string", example="Doe"),
     *                 @OA\Property(property="role", type="integer", example=1),
     *                 @OA\Property(property="verified", type="boolean", example=true),
     *                 @OA\Property(property="company_id", type="integer", example=1)
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Validation errors",
     *         @OA\JsonContent(
     *             @OA\Property(property="name", type="array", @OA\Items(type="string")),
     *             @OA\Property(property="username", type="array", @OA\Items(type="string")),
     *             @OA\Property(property="firstname", type="array", @OA\Items(type="string")),
     *             @OA\Property(property="lastname", type="array", @OA\Items(type="string")),
     *             @OA\Property(property="password", type="array", @OA\Items(type="string")),
     *             @OA\Property(property="company_id", type="array", @OA\Items(type="string")),
     *             @OA\Property(property="email", type="array", @OA\Items(type="string"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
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


    /**
     * @OA\Post(
     *     path="/api/v1/auth/logout",
     *     summary="Logout user",
     *     description="Logs out the authenticated user and deactivates the JWT token",
     *     tags={"Authentication"},
     *     security={{"Bearer": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="User logged out successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="res", type="boolean", example=true),
     *             @OA\Property(property="success", type="string", example="Deleted token correctly")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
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
