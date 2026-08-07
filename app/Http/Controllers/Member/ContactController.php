<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

class ContactController extends Controller
{
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'    => 'required|string|max:255',
            'email'   => 'required|email|max:255',
            'phone'   => 'required|string|max:20',
            'message' => 'required|string|min:10|max:2000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $name    = $request->name;
        $email   = $request->email;
        $phone   = $request->phone;
        $message = $request->message;

        $mail = new PHPMailer(true);

        try {
            // Server settings — pulled from your existing .env mail config
            $mail->isSMTP();
            $mail->Host       = env('MAIL_HOST');
            $mail->SMTPAuth   = true;
            $mail->Username   = env('MAIL_USERNAME');
            $mail->Password   = env('MAIL_PASSWORD');
            $mail->SMTPSecure = env('MAIL_ENCRYPTION', PHPMailer::ENCRYPTION_STARTTLS);
            $mail->Port       = env('MAIL_PORT', 587);

         
            $mail->setFrom(
                env('MAIL_FROM_ADDRESS'),
                env('MAIL_FROM_NAME', 'BNI Trivandrum')
            );
            $mail->addAddress(env('MAIL_FROM_ADDRESS'));
            $mail->addReplyTo($email, $name);

            // Content
            $mail->isHTML(true);
            $mail->Subject = 'New Contact Form Submission — BNI Trivandrum';
            $mail->Body    = "
                <div style='font-family: Arial, sans-serif; color: #2e2e2e;'>
                    <h2 style='color: #C31526;'>New Contact Form Submission</h2>
                    <p><strong>Name:</strong> {$name}</p>
                    <p><strong>Email:</strong> {$email}</p>
                    <p><strong>Mobile:</strong> {$phone}</p>
                    <div style='margin-top: 12px; padding: 12px; background: #F6F4F1; border-radius: 8px;'>
                        <p style='margin: 0; font-weight: bold;'>Message</p>
                        <p style='margin: 4px 0 0;'>" . nl2br(e($message)) . "</p>
                    </div>
                </div>
            ";
            $mail->AltBody = "New contact form submission\n\nName: {$name}\nEmail: {$email}\nMobile: {$phone}\n\nMessage:\n{$message}";

            $mail->send();
        } catch (PHPMailerException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to send your message. Please try again or use WhatsApp.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Your message has been sent successfully.',
        ]);
    }
}