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

class EmailController extends Controller
{
    use PaginationTrait;
    
    public function index(Request $request) {
        $paginationParams = $this->validatePaginationParams($request);
        
        $email = Email::where('is_deleted',false)->paginate($paginationParams['per_page']);
        return EmailResource::collection($email);
    }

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
     * 
     */
    public function show(Request $request){
        $email = Email::where('is_deleted',false)->find($request->email);
        return EmailResource::collection($email);
    }

    /**
     * 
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
     * 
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
     * funcion para enviar un nuevo codigo 
     * cuando este alla vencido 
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
     * Funcion para verificar el codigo 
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
