<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/src/LeaveDesk.php';
$db=LeaveDesk::connect(':memory:'); LeaveDesk::initialize($db); $desk=new LeaveDesk($db);
$count=0;
function check(bool $result,string $label): void {
    global $count;
    if(!$result){ throw new RuntimeException($label); }
    $count++; echo "PASS $label\n";
}
function denied(callable $fn,string $label): void {
    try { $fn(); } catch(LeaveError) { check(true,$label); return; }
    check(false,$label);
}
$id=$desk->request('employee-a','2026-12-21','2026-12-23','Annual');
check($id===1,'creates request');
check($desk->recent('employee-a')[0]['days']===3,'inclusive calendar days');
check($desk->recent('employee-b')===[],'other employee cannot read the request');
check($desk->activity('employee-b')===[],'other employee cannot read history');
check(count($desk->recent('reviewer'))===1,'review queue sees the request');
denied(fn()=>$desk->decide('employee-a',$id,'Approved'),'employee cannot approve');
denied(fn()=>$desk->request('reviewer','2026-12-21','2026-12-23','Annual'),'reviewer cannot submit employee leave');
denied(fn()=>$desk->request('employee-a','2026-02-30','2026-03-03','Annual'),'impossible date is rejected');
denied(fn()=>$desk->request('employee-a','2026-12-23','2026-12-21','Annual'),'backward range is rejected');
denied(fn()=>$desk->request('employee-a','2026-12-21','2027-01-31','Annual'),'30-day maximum is enforced');
denied(fn()=>$desk->request('employee-a','2026-12-21','2026-12-23',[]),'invalid category is rejected');
check($desk->decide('reviewer',$id,'Approved'),'reviewer approves');
check($desk->recent('employee-a')[0]['status']==='Approved','employee sees final decision');
check(!$desk->decide('reviewer',$id,'Approved'),'exact repeat is a no-op');
denied(fn()=>$desk->decide('reviewer',$id,'Declined'),'conflicting repeat is rejected');
check(count($desk->activity('employee-a'))===2,'history contains request plus one decision');
$second=$desk->request('employee-b','2026-12-21','2026-12-21','Personal');
check($desk->recent('employee-b')[0]['days']===1,'same-day request counts once');
$db->exec("CREATE TRIGGER block_audit BEFORE INSERT ON leave_event WHEN NEW.action = 'Declined' BEGIN SELECT RAISE(ABORT,'test rollback'); END");
try {
    $desk->decide('reviewer',$second,'Declined');
    check(false,'test trigger aborted review');
} catch(PDOException) {
    check($desk->recent('employee-b')[0]['status']==='Pending','state rolls back if audit insert fails');
}
echo "$count workflow checks passed.\n";
