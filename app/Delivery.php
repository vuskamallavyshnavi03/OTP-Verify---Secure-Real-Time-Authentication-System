<?php
declare(strict_types=1);
final class Delivery {
    public static function send(string $channel, string $destination, string $otp): void {
        if ($channel === 'email') self::email($destination, $otp);
        else self::sms($destination, $otp);
    }
    private static function demo(string $channel, string $destination, string $otp): void {
        $line = date('c') . " | {$channel} | {$destination} | OTP={$otp}" . PHP_EOL;
        file_put_contents(BASE_PATH . '/storage/otp.log', $line, FILE_APPEND | LOCK_EX);
    }
    private static function email(string $to, string $otp): void {
        if (envv('MAIL_MODE','demo') === 'demo') { self::demo('email',$to,$otp); return; }
        $autoload = BASE_PATH . '/vendor/autoload.php';
        if (!is_file($autoload)) throw new RuntimeException('PHPMailer missing. Run composer install.');
        require_once $autoload;
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP(); $mail->Host=envv('MAIL_HOST'); $mail->SMTPAuth=true;
        $mail->Username=envv('MAIL_USERNAME'); $mail->Password=envv('MAIL_PASSWORD');
        $mail->Port=(int)envv('MAIL_PORT','587');
        $enc = strtolower(envv('MAIL_ENCRYPTION','tls'));
        if ($enc === 'tls') $mail->SMTPSecure=PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        if ($enc === 'ssl') $mail->SMTPSecure=PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
        $mail->setFrom(envv('MAIL_FROM_ADDRESS'), envv('MAIL_FROM_NAME','OTP Verify'));
        $mail->addAddress($to); $mail->isHTML(true); $mail->Subject='Your OTP Verification Code';
        $mail->Body='<p>Your OTP is <strong>'.htmlspecialchars($otp,ENT_QUOTES,'UTF-8').'</strong>.</p><p>It expires in '.(int)envv('OTP_TTL_SECONDS','300').' seconds. Do not share it.</p>';
        $mail->AltBody="Your OTP is {$otp}. It expires soon. Do not share it."; $mail->send();
    }
    private static function sms(string $to, string $otp): void {
        if (envv('SMS_MODE','demo') === 'demo') { self::demo('sms',$to,$otp); return; }
        $key=envv('MSG91_AUTH_KEY'); $template=envv('MSG91_TEMPLATE_ID'); $sender=envv('MSG91_SENDER_ID');
        if (!$key || !$template || !$sender) throw new RuntimeException('Configure MSG91 credentials and approved template in .env.');
        $payload=json_encode(['template_id'=>$template,'recipients'=>[['mobiles'=>preg_replace('/\D/','',$to),'var1'=>'OTP Verify','var2'=>$otp]]]);
        $ch=curl_init('https://control.msg91.com/api/v5/flow/');
        curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_RETURNTRANSFER=>true,CURLOPT_HTTPHEADER=>['accept: application/json','authkey: '.$key,'content-type: application/json'],CURLOPT_POSTFIELDS=>$payload,CURLOPT_TIMEOUT=>20]);
        $response=curl_exec($ch); $status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE); $error=curl_error($ch); curl_close($ch);
        if ($response===false || $status<200 || $status>=300) throw new RuntimeException('SMS provider error: '.($error ?: 'HTTP '.$status));
    }
}
