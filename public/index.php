<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
verifyCsrf();
$action=$_POST['action']??'';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    try {
        if ($action==='register') {
            $name=trim($_POST['name']??''); $email=strtolower(trim($_POST['email']??'')); $phone=trim($_POST['phone']??''); $password=$_POST['password']??'';
            if (mb_strlen($name)<2 || !filter_var($email,FILTER_VALIDATE_EMAIL) || !preg_match('/^\+?[0-9]{10,15}$/',$phone) || strlen($password)<8) throw new RuntimeException('Enter a valid name, email, phone number and password (8+ characters).');
            $id=Auth::register($name,$email,$phone,$password); $_SESSION['pending_user_id']=$id;
            $otp=OtpService::issue($id,'email',$email); $_SESSION['demo_otp']=$otp; flash('success','Account created. Verify your email OTP to continue.'); redirect('index.php?page=verify&channel=email');
        }
        if ($action==='login') {
            if (!Auth::login(strtolower(trim($_POST['email']??'')),$_POST['password']??'')) throw new RuntimeException('Invalid email or password.');
            redirect('index.php?page=dashboard');
        }
        if ($action==='send_otp' || $action==='resend') {
            $uid=(int)($_SESSION['pending_user_id']??$_SESSION['user_id']??0); if (!$uid) throw new RuntimeException('Please register or log in first.');
            $channel=$_POST['channel']??'email'; $u=Database::connection()->prepare('SELECT email,phone FROM users WHERE id=?'); $u->execute([$uid]); $user=$u->fetch(); if (!$user) throw new RuntimeException('Account not found.');
            $otp=OtpService::issue($uid,$channel,$channel==='email'?$user['email']:$user['phone']); $_SESSION['demo_otp']=$otp;
            flash('success','OTP sent using '.$channel.'.'); redirect('index.php?page=verify&channel='.$channel);
        }
        if ($action==='verify') {
            $uid=(int)($_SESSION['pending_user_id']??$_SESSION['user_id']??0); $channel=$_POST['channel']??'email'; $otp=trim($_POST['otp']??'');
            if (OtpService::verify($uid,$channel,$otp)) {
                unset($_SESSION['demo_otp']); if (!empty($_SESSION['pending_user_id'])) { $_SESSION['user_id']=$uid; unset($_SESSION['pending_user_id']); session_regenerate_id(true); }
                flash('success',ucfirst($channel).' verified successfully.'); redirect('index.php?page=dashboard');
            }
            throw new RuntimeException('Incorrect, expired, or locked OTP. Request a new code if allowed.');
        }
        if ($action==='logout') { Auth::logout(); flash('success','You have been logged out.'); redirect('index.php'); }
    } catch(Throwable $e) { flash('error',$e instanceof PDOException && $e->getCode()==='23000'?'An account with this email already exists.':$e->getMessage()); }
}
$page=$_GET['page']??'home'; $user=Auth::user(); $flash=getFlash();
if ($page==='dashboard' && !$user) redirect('index.php?page=login');
if ($page==='verify' && empty($_SESSION['pending_user_id']) && !$user) redirect('index.php?page=register');
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>OTP Verify – Secure Authentication</title><link rel="stylesheet" href="assets/style.css"></head><body>
<header class="top"><a class="brand" href="index.php">🔐 OTP Verify</a><nav><a href="index.php">Home</a><?php if($user):?><a href="index.php?page=dashboard">Dashboard</a><?php else:?><a href="index.php?page=login">Login</a><a href="index.php?page=register">Register</a><?php endif;?></nav></header>
<main class="wrap">
<?php if($flash):?><div class="alert <?=e($flash['type'])?>"><?=e($flash['message'])?></div><?php endif;?>
<?php if($page==='home'):?>
<section class="hero"><span class="pill">SECURE • SIMPLE • REAL-TIME</span><h1>Verify every login.<br><em>Protect every account.</em></h1><p>A PHP and MySQL authentication system with one-time passwords delivered through email or SMS.</p><div class="actions"><a class="btn" href="index.php?page=register">Create account</a><a class="btn secondary" href="index.php?page=login">Sign in</a></div></section>
<section class="features"><article><b>✉️ Email OTP</b><p>Verify account ownership with a time-limited email code.</p></article><article><b>📱 SMS OTP</b><p>Send a one-time code to a registered mobile number.</p></article><article><b>🛡️ Secure validation</b><p>Hashed OTP storage, expiry, attempt limits and CSRF protection.</p></article></section>
<?php elseif($page==='register'):?>
<section class="panel"><h2>Create your account</h2><p class="muted">Register, then verify the email OTP.</p><form method="post"><?=csrfField()?><input type="hidden" name="action" value="register"><label>Full name</label><input name="name" required minlength="2" maxlength="100" autocomplete="name"><label>Email address</label><input type="email" name="email" required autocomplete="email"><label>Mobile number</label><input name="phone" required pattern="\+?[0-9]{10,15}" placeholder="e.g. +919876543210"><label>Password</label><input type="password" name="password" required minlength="8" autocomplete="new-password"><button class="btn">Register & send OTP</button></form><p class="muted">Already registered? <a href="index.php?page=login">Sign in</a></p></section>
<?php elseif($page==='login'):?>
<section class="panel"><h2>Welcome back</h2><form method="post"><?=csrfField()?><input type="hidden" name="action" value="login"><label>Email address</label><input type="email" name="email" required autocomplete="email"><label>Password</label><input type="password" name="password" required autocomplete="current-password"><button class="btn">Login</button></form><p class="muted">New here? <a href="index.php?page=register">Create an account</a></p></section>
<?php elseif($page==='verify'): $channel=$_GET['channel']??'email'; if(!in_array($channel,['email','sms'],true))$channel='email';?>
<section class="panel"><div class="bigicon">✉️</div><h2>Verify your <?=e($channel==='email'?'email':'mobile number')?></h2><p class="muted">Enter the 6-digit one-time password. It expires in <?= (int)envv('OTP_TTL_SECONDS','300')/60 ?> minutes.</p><form method="post"><?=csrfField()?><input type="hidden" name="action" value="verify"><input type="hidden" name="channel" value="<?=e($channel)?>"><label>6-digit OTP</label><input class="otp" name="otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required placeholder="••••••"><button class="btn">Verify OTP</button></form><form method="post" class="inline"><?=csrfField()?><input type="hidden" name="action" value="resend"><input type="hidden" name="channel" value="<?=e($channel)?>"><button class="linkbtn">Resend OTP</button></form>
<?php if(!empty($_SESSION['demo_otp'])):?><div class="demo">DEMO OTP: <strong><?=e($_SESSION['demo_otp'])?></strong><small>Demo mode only. Do not use demo delivery in production.</small></div><?php endif;?>
<div class="switch">Need the other channel? <a href="index.php?page=verify&channel=<?=$channel==='email'?'sms':'email'?>">Send <?= $channel==='email'?'SMS':'email' ?> OTP</a></div></section>
<?php elseif($page==='dashboard' && $user):?>
<section class="panel wide"><span class="pill">ACCOUNT DASHBOARD</span><h2>Hello, <?=e($user['name'])?> 👋</h2><p class="muted">Your account verification status</p><div class="status"><div><span>Email</span><b><?=$user['email_verified_at']?'✓ Verified':'○ Not verified'?></b></div><div><span>Mobile</span><b><?=$user['phone_verified_at']?'✓ Verified':'○ Not verified'?></b></div></div><p><?=e($user['email'])?> · <?=e($user['phone'])?></p>
<?php foreach(['email'=>'Email','sms'=>'SMS'] as $c=>$label): if(($c==='email'&&!$user['email_verified_at'])||($c==='sms'&&!$user['phone_verified_at'])):?><form method="post" class="inline"><?=csrfField()?><input type="hidden" name="action" value="send_otp"><input type="hidden" name="channel" value="<?=$c?>"><button class="btn secondary">Verify by <?=$label?></button></form><?php endif; endforeach;?>
<form method="post" class="inline"><?=csrfField()?><input type="hidden" name="action" value="logout"><button class="linkbtn">Log out</button></form></section>
<?php else:?><section class="panel"><h2>Page not found</h2><a href="index.php">Go home</a></section><?php endif;?>
</main><footer>OTP Verify · PHP + MySQL · Educational project</footer><script src="assets/app.js"></script></body></html>
