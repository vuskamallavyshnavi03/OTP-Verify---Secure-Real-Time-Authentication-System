<?php
declare(strict_types=1);
final class OtpService {
    public static function issue(int $userId, string $channel, string $destination): ?string {
        if (!in_array($channel,['email','sms'],true)) throw new InvalidArgumentException('Invalid OTP channel.');
        $pdo=Database::connection();
        $q=$pdo->prepare('SELECT created_at FROM otp_codes WHERE user_id=? AND channel=? ORDER BY id DESC LIMIT 1');
        $q->execute([$userId,$channel]); $last=$q->fetchColumn();
        if ($last && time()-strtotime((string)$last)<(int)envv('OTP_RESEND_COOLDOWN','60')) throw new RuntimeException('Please wait before requesting another OTP.');
        $q=$pdo->prepare('SELECT COUNT(*) FROM otp_codes WHERE user_id=? AND created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)');
        $q->execute([$userId]);
        if ((int)$q->fetchColumn()>=(int)envv('OTP_DAILY_LIMIT','10')) throw new RuntimeException('Daily OTP limit reached. Try again tomorrow.');
        $otp=(string)random_int(100000,999999);
        $expires=date('Y-m-d H:i:s',time()+(int)envv('OTP_TTL_SECONDS','300'));
        $pdo->prepare('INSERT INTO otp_codes(user_id,channel,code_hash,expires_at) VALUES(?,?,?,?)')
            ->execute([$userId,$channel,password_hash($otp,PASSWORD_DEFAULT),$expires]);
        try { Delivery::send($channel,$destination,$otp); }
        catch(Throwable $e) { $pdo->prepare('UPDATE otp_codes SET consumed_at=NOW() WHERE user_id=? AND channel=? AND consumed_at IS NULL')->execute([$userId,$channel]); throw $e; }
        return envv('DEMO_SHOW_OTP','true')==='true' && isDemo() && envv($channel==='email'?'MAIL_MODE':'SMS_MODE','demo')==='demo' ? $otp : null;
    }
    public static function verify(int $userId,string $channel,string $otp): bool {
        $pdo=Database::connection();
        $s=$pdo->prepare('SELECT id,code_hash,expires_at,attempts FROM otp_codes WHERE user_id=? AND channel=? AND consumed_at IS NULL ORDER BY id DESC LIMIT 1');
        $s->execute([$userId,$channel]); $row=$s->fetch();
        if (!$row || strtotime($row['expires_at'])<time() || (int)$row['attempts'] >= (int)envv('OTP_MAX_ATTEMPTS','5')) return false;
        if (!password_verify($otp,$row['code_hash'])) {
            $pdo->prepare('UPDATE otp_codes SET attempts=attempts+1 WHERE id=?')->execute([$row['id']]); return false;
        }
        $pdo->prepare('UPDATE otp_codes SET consumed_at=NOW() WHERE id=?')->execute([$row['id']]);
        $field=$channel==='email'?'email_verified_at':'phone_verified_at';
        $pdo->prepare("UPDATE users SET {$field}=NOW() WHERE id=?")->execute([$userId]);
        return true;
    }
}
