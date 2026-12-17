<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/src/LeaveDesk.php';
header("Content-Security-Policy: default-src 'none'; style-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');
session_name('TASKVIBE_DEMO');
session_start(['use_strict_mode'=>1,'use_only_cookies'=>1,'cookie_httponly'=>1,'cookie_samesite'=>'Strict','cookie_secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off']);
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$_SESSION['sandbox'] ??= bin2hex(random_bytes(24));
$_SESSION['role'] ??= 'employee-a';
const ROLES=['employee-a'=>'Mika · Employee','employee-b'=>'Tari · Employee','reviewer'=>'Nora · Reviewer'];
function h(mixed $value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function token(): string { return '<input type="hidden" name="csrf" value="'.h($_SESSION['csrf']).'">'; }
try {
    $db=LeaveDesk::connect(dirname(__DIR__).'/var/'.$_SESSION['sandbox'].'.sqlite');
    LeaveDesk::initialize($db);
    $desk=new LeaveDesk($db);
    if ($_SERVER['REQUEST_METHOD']==='POST') {
        if (!is_string($_POST['csrf']??null) || !hash_equals($_SESSION['csrf'],$_POST['csrf'])) {
            http_response_code(403); exit('This form expired. Reload the workspace and try again.');
        }
        try {
            $action=$_POST['action']??'';
            $role=$_SESSION['role'];
            if ($action==='switch' && is_string($_POST['role']??null) && isset(ROLES[$_POST['role']])) {
                session_regenerate_id(true);
                $_SESSION['role']=$_POST['role'];
                $_SESSION['csrf']=bin2hex(random_bytes(32));
                $_SESSION['message']='Demo role changed.';
            } elseif ($action==='request') {
                $id=$desk->request($role,$_POST['start']??null,$_POST['end']??null,$_POST['category']??null);
                $_SESSION['message']='Request #'.$id.' sent for review.';
            } elseif ($action==='review') {
                $id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                $decision=$_POST['decision']??'';
                if ($id===false || !is_string($decision)) { throw new LeaveError('Invalid review decision.'); }
                $changed=$desk->decide($role,$id,$decision);
                $_SESSION['message']=$changed?'Decision saved for request #'.$id.'.':'That decision was already saved.';
            } else { throw new LeaveError('Unknown action.'); }
        } catch (LeaveError $error) { $_SESSION['error']=$error->getMessage(); }
        header('Location: ./',true,303); exit;
    }
    if (!in_array($_SERVER['REQUEST_METHOD'],['GET','HEAD'],true)) {
        header('Allow: GET, HEAD, POST'); http_response_code(405); exit('Method not allowed.');
    }
    $role=$_SESSION['role']; $rows=$desk->recent($role); $activity=$desk->activity($role);
} catch (Throwable $error) {
    error_log('TaskVibe demo storage failed ('.get_class($error).').');
    http_response_code(503); exit('The demo workspace is temporarily unavailable.');
}
$message=$_SESSION['message']??''; $error=$_SESSION['error']??'';
unset($_SESSION['message'],$_SESSION['error']);
$counts=array_fill_keys(['Pending','Approved','Declined'],0);
foreach ($rows as $row) { $counts[$row['status']]++; }
?>
<!doctype html><html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title>TaskVibe · Leave Desk</title><link rel="stylesheet" href="desk.css"></head><body>
<a class="skip" href="#main">Skip to content</a>
<header class="mast"><div class="wrap bar"><strong><span class="mark">T</span> TaskVibe</strong><span>Synthetic workspace</span></div></header>
<main id="main" class="wrap">
<section class="hero"><div><p class="eyebrow">PEOPLE OPERATIONS / LEAVE</p><h1>Leave desk</h1><p>Submit a request, review a decision, and follow the record.</p></div>
<form class="role" method="post"><?=token()?><input type="hidden" name="action" value="switch"><label for="role">Explore as</label><div class="bar"><select name="role" id="role"><?php foreach(ROLES as $id=>$name): ?><option value="<?=h($id)?>"<?=$id===$role?' selected':''?>><?=h($name)?></option><?php endforeach; ?></select><button class="secondary">Switch</button></div></form></section>
<?php if($message): ?><p class="notice" role="status"><?=h($message)?></p><?php endif; ?>
<?php if($error): ?><p class="notice error" role="alert"><?=h($error)?></p><?php endif; ?>
<section class="stats" aria-label="Status counts for up to 50 recent requests">
<?php foreach($counts as $state=>$count): ?><article class="card stat"><span class="pill <?=h(strtolower($state))?>"><?=h($state)?></span><strong><?=$count?></strong><small><?=$count===1?'request':'requests'?></small></article><?php endforeach; ?>
</section>
<div class="grid"><section class="card list">
<p class="eyebrow"><?=$role==='reviewer'?'REVIEWER VIEW':'EMPLOYEE VIEW'?></p><h2><?=$role==='reviewer'?'Review queue':'Your requests'?></h2>
<?php if(!$rows): ?><div class="empty"><strong>No requests yet</strong><p><?=$role==='reviewer'?'Switch to an employee to create the first request.':'Submit a sample request to see it here.'?></p></div><?php endif; ?>
<?php foreach($rows as $row): ?><article class="request"><div class="bar"><h3>#<?=h($row['id'])?> · <?=h($row['category'])?> leave</h3><span class="pill <?=h(strtolower($row['status']))?>"><?=h($row['status'])?></span></div>
<p><?=h($row['start_on'])?> to <?=h($row['end_on'])?> · <?=h($row['days'])?> calendar <?= (int)$row['days']===1?'day':'days' ?></p>
<?php if($role==='reviewer'): ?><p><?=h(ROLES[$row['owner']])?></p><?php if($row['status']==='Pending'): ?>
<form class="actions" method="post"><?=token()?><input type="hidden" name="action" value="review"><input type="hidden" name="id" value="<?=h($row['id'])?>"><button name="decision" value="Approved" aria-label="Approve request <?=h($row['id'])?>">Approve</button> <button class="secondary" name="decision" value="Declined" aria-label="Decline request <?=h($row['id'])?>">Decline</button></form>
<?php endif; endif; ?></article><?php endforeach; ?></section>
<aside class="rail">
<?php if($role!=='reviewer'): ?><section class="card"><p class="eyebrow">NEW REQUEST</p><h2>Plan time off</h2>
<form method="post"><?=token()?><input type="hidden" name="action" value="request">
<label for="start">Start date</label><input required type="date" name="start" id="start">
<label for="end">End date</label><input required type="date" name="end" id="end">
<label for="category">Category</label><select required id="category" name="category"><option value="">Choose a category</option><option>Annual</option><option>Personal</option><option>Other</option></select>
<p class="muted">Dates are inclusive. Limit: 30 calendar days.</p><button>Submit request</button></form></section><?php endif; ?>
<section class="card"><p class="eyebrow">REQUEST HISTORY</p><h2>Recent activity</h2>
<?php if(!$activity): ?><p class="muted">Actions appear here after a request is made.</p><?php endif; ?>
<ol><?php foreach($activity as $event): ?><li><strong><?=h($event['action'])?> #<?=h($event['leave_id'])?></strong><small><?=h(ROLES[$event['actor']])?> · <?=h($event['recorded_at'])?> UTC</small></li><?php endforeach; ?></ol></section></aside></div>
<footer>TaskVibe portfolio demo. Role switching is simulated. Never enter real employee data.</footer></main></body></html>
