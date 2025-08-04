<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Email;
use App\Http\Requests\StoreEmailRequest;
use App\Http\Requests\UpdateEmailRequest;
use App\Http\Resources\EmailResource;
use App\Http\Resources\SendExpirytCodeResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Nette\Utils\Random;
use Carbon\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Validator;
use App\Traits\PaginationTrait;

/**
 * @OA\PathItem(
 *     path="/api/v1/emails"
 * )
 */
class EmailController extends Controller
{
    use PaginationTrait;
    
    /**
     * @OA\Get(
     *     path="/api/v1/emails",
     *     summary="Get all emails",
     *     description="Returns a paginated list of all emails",
     *     tags={"Emails"},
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
     *         description="Emails retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Email")),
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
        
        $email = Email::where('is_deleted',false)->paginate($paginationParams['per_page']);
        return EmailResource::collection($email);
    }

    /**
     * @OA\Post(
     *     path="/api/v1/emails",
     *     summary="Create a new email",
     *     description="Creates a new email record with validation",
     *     tags={"Emails"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"userid", "email"},
     *             @OA\Property(
     *                 property="userid",
     *                 type="integer",
     *                 description="ID of the associated user",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="email",
     *                 type="string",
     *                 format="email",
     *                 description="Email address (must be unique)",
     *                 example="user@example.com"
     *             ),
     *             @OA\Property(
     *                 property="verified",
     *                 type="boolean",
     *                 description="Whether the email is verified",
     *                 example=false
     *             ),
     *             @OA\Property(
     *                 property="confirmed",
     *                 type="boolean",
     *                 description="Whether the email is confirmed",
     *                 example=false
     *             ),
     *             @OA\Property(
     *                 property="createdby",
     *                 type="integer",
     *                 description="ID of user who created the email",
     *                 example=1
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Email created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="email", type="integer", example=1),
     *             @OA\Property(property="msg", type="string", example="Created successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation errors",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function store(Request $request){
        $validator = Validator::make($request->all(),[
                'userid'    => 'required|integer',
                'email'     => 'required|email|unique:email,email,',
                'verified'  => 'nullable|boolean',
                'confirmed'  => 'nullable|boolean',
                'createdby'  => 'nullable|integer',
        ]);
        if ($validator->fails()){
            return response()->json([
                'error' => 'Error de validación',
                'messages' => $validator->errors(),
            ], 422); // Código de estado 422: Entidad no procesable
        }
        $email = new Email();
        $email->user_id     = $request->userid;
        $email->email       = $request->email;
        $email->verified    = $request->has('verified') ? $request->verified  : false;
        $email->confirmed   = $request->has('confirmed') ? $request->confirmed : false;
        $email->createdby     = $request->createdby;
        $email->save();

        return response()->json([
            "success" => true,
            "email" => $email->id,
            "msg"   => "Created successfully"
        ], 201);

    }

    /**
     * @OA\Get(
     *     path="/api/v1/emails/{email}",
     *     summary="Get a specific email",
     *     description="Returns the details of a specific email by ID",
     *     tags={"Emails"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="email",
     *         in="path",
     *         description="Email ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Email retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Email"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Email not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function show(Request $request){
        $email = Email::where('is_deleted',false)->find($request->email);
        return EmailResource::collection($email);
    }

    /**
     * @OA\Put(
     *     path="/api/v1/emails/{email}",
     *     summary="Update an email",
     *     description="Updates an existing email record with validation",
     *     tags={"Emails"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="email",
     *         in="path",
     *         description="ID of the email to update",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"userid", "email"},
     *             @OA\Property(
     *                 property="userid",
     *                 type="integer",
     *                 description="ID of the associated user",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="email",
     *                 type="string",
     *                 format="email",
     *                 description="Email address (must be unique)",
     *                 example="user@example.com"
     *             ),
     *             @OA\Property(
     *                 property="verified",
     *                 type="boolean",
     *                 description="Whether the email is verified",
     *                 example=false
     *             ),
     *             @OA\Property(
     *                 property="confirmed",
     *                 type="boolean",
     *                 description="Whether the email is confirmed",
     *                 example=false
     *             ),
     *             @OA\Property(
     *                 property="lastupdatedby",
     *                 type="integer",
     *                 description="ID of user who last updated the email",
     *                 example=1
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Email updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="email", type="integer", example=1),
     *             @OA\Property(property="msg", type="string", example="Updated successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Email not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation errors",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function update(Request $request){
        $validator = Validator::make($request->all(),[
            'userid'    => 'required|integer',
            'email'     => 'required|email|unique:email,email,',
            'verified'  => 'nullable|boolean',
            'confirmed'  => 'nullable|boolean',
            'createdby'  => 'nullable|integer',
        ]);
        if ($validator->fails()){
            return response()->json([
                'error' => 'Error de validación',
                'messages' => $validator->errors(),
            ], 422); // Código de estado 422: Entidad no procesable
        }
        $email = Email::findorfail($request->email);
        $email->user_id         = $request->userid;
        $email->email           = $request->email;
        $email->verified        = $request->has('verified') ? $request->verified  : false;
        $email->confirmed       = $request->has('confirmed') ? $request->confirmed : false;
        $email->lastupdatedby   = $request->lastupdatedby;
        $email->save();

        return response()->json([
            "success" => true,
            "email" => $email->id,
            "msg"   => "Updated successfully"
        ], 201);
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/emails/{email}",
     *     summary="Delete an email",
     *     description="Deletes an email record (soft delete)",
     *     tags={"Emails"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="email",
     *         in="path",
     *         description="ID of the email to delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Email deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="email", type="integer", example=1),
     *             @OA\Property(property="msg", type="string", example="Deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Email not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function destroy(Request $request){
        $email = Email::findorfail($request->email);
        $email->is_deleted = true;
        $email->save();

        return response()->json([
            "success" => true,
            "email" => $email->id,
            "msg"   => "Deleted successfully"
        ], 200);
    }
    
    /**
     * @OA\Post(
     *     path="/api/v1/emails/send-expiry-code",
     *     summary="Send expiry verification code",
     *     description="Sends a new verification code when the previous one has expired",
     *     tags={"Emails"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"username", "email"},
     *             @OA\Property(
     *                 property="username",
     *                 type="string",
     *                 description="Username of the user",
     *                 example="john_doe"
     *             ),
     *             @OA\Property(
     *                 property="email",
     *                 type="string",
     *                 format="email",
     *                 description="Email address to send the code to",
     *                 example="user@example.com"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Verification code sent successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="msg", type="string", example="verification code sent"),
     *             @OA\Property(property="data", ref="#/components/schemas/Email")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="User or email not found",
     *         @OA\JsonContent(
     *             @OA\Property(property="res", type="string", example="error"),
     *             @OA\Property(property="msg", type="string", example="user not found")
     *         )
     *     )
     * )
     */
    public function SendExpirytCode(Request $request){
        $username   = $request->get('username');
        $email      = $request->get('email');
        /*Chequeo que existe el usuario*/
        $user = User::Where('username',$username)->first();
        if (!$user) {
            return response()->json([
                "res" => "error",
                "msg" => "user not found",
            ], 404);
        }
        /*Chequeo que existe el email*/
        $email = Email::Where('user_id',$user->id)->Where('email',$email)->first();
        if (!$email) {
            return response()->json([
                "res" => "error",
                "msg" => "email not found",
            ], 404);
        }
        /*Asignar el nuevo código */
        // $hashedCode = hash('sha256', random_int(1, 999999));
        $email->verificationcode = Crypt::encryptString(random_int(1, 999999));
        $email->save();

        return response()->json([
            "msg"   => "verification code sent",
            "data"  => new SendExpirytCodeResource($email)
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/v1/emails/verify-code",
     *     summary="Verify email verification code",
     *     description="Verifies the email verification code and marks the email as verified",
     *     tags={"Emails"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"code", "email"},
     *             @OA\Property(
     *                 property="code",
     *                 type="string",
     *                 description="Verification code to verify",
     *                 example="123456"
     *             ),
     *             @OA\Property(
     *                 property="email",
     *                 type="string",
     *                 format="email",
     *                 description="Email address associated with the code",
     *                 example="user@example.com"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Email verified successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="res", type="string", example="success"),
     *             @OA\Property(property="msg", type="string", example="verified code")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Code expired or invalid",
     *         @OA\JsonContent(
     *             @OA\Property(property="res", type="string", example="error"),
     *             @OA\Property(property="msg", type="string", example="code expired")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Email not found or already verified",
     *         @OA\JsonContent(
     *             @OA\Property(property="res", type="string", example="error"),
     *             @OA\Property(property="msg", type="string", example="email not found")
     *         )
     *     )
     * )
     */
    public function VerifyEmailCode(Request $request){
        $code = $request->code;
        $email= Email::Where('email',$request->email)->first();
        /**Compruebo si existe un email valido */
        if(!$email){
            return response()->json([
                "res" => "error",
                "msg" => "email not found",
            ], 404);
        }
        /**Compruebo que el email ya este verificado previamente*/
        if($email->verified ==  true){
            return response()->json([
                "res" => "error",
                "msg" => "The email is already verified",
            ], 404);
        }
        /**Compruebo que el codigo no halla expirado */
        $now = Carbon::now();
        $created = Carbon::parse($email->created_at);
        //$expiryDate = Carbon::parse($email->expirydate);
        $minutes = $now->diffInMinutes($created);
        if($minutes > 10){
            return response()->json([
                "res" => "error",
                "msg" => "code expired",
            ], 400);
        }
        if (password_verify($code,$email->verificationcode) && $minutes <= 10){
            $user = User::findorfail($email->user_id);
            $email->verified = true;  
            $user->verified = true;
            $email->save();  
            $user->save();
            return response()->json([
                "res" => "success",
                "msg" => "verified code",
            ], 200);
        }
        return response()->json([
            "res" => "error",
            "msg" => "unverified code",
        ], 400);
    }
}
