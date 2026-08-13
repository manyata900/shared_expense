<?php
require_once 'includes/header.php';
require_login();
$gid=(int)($_GET['group_id']??0);
$search=trim($_GET['search']??'');
$page=max(1,(int)($_GET['page']??1));
$perPage=10;
$offset=($page-1)*$perPage;
if($gid){ require_group_member($pdo,$gid); $g=group_workspace_header($pdo,$gid,'history'); }
$where=$gid?'th.group_id=?':'th.user_id=?';
$params=[$gid ?: current_user_id()];
if($search!==''){
    $where.=' AND (th.action_type LIKE ? OR th.details LIKE ? OR u.name LIKE ? OR g.group_name LIKE ?)';
    $like='%'.$search.'%'; array_push($params,$like,$like,$like,$like);
}
$countSql='SELECT COUNT(*) FROM transaction_history th JOIN users u ON u.id=th.user_id LEFT JOIN groups g ON g.id=th.group_id WHERE '.$where;
$c=$pdo->prepare($countSql); $c->execute($params); $total=(int)$c->fetchColumn();
$sql='SELECT th.*, u.name, g.group_name FROM transaction_history th JOIN users u ON u.id=th.user_id LEFT JOIN groups g ON g.id=th.group_id WHERE '.$where.' ORDER BY th.created_at DESC LIMIT '.$perPage.' OFFSET '.$offset;
$s=$pdo->prepare($sql); $s->execute($params); $rows=$s->fetchAll();
$totalPages=max(1,(int)ceil($total/$perPage));
?>
<div class="card p-4"><div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><div><h3 class="fw-bold mb-0">Transaction History</h3><p class="small-muted mb-0">Complete activity log with search and pagination.</p></div><?php if($gid): ?><a class="btn btn-outline-secondary" href="group-details.php?id=<?=$gid?>">Back to Overview</a><?php endif; ?></div>
<form class="row g-2 mb-3"><input type="hidden" name="group_id" value="<?=$gid?>"><div class="col-md-10"><input class="form-control" name="search" value="<?=e($search)?>" placeholder="Search action, details, user, or group"></div><div class="col-md-2"><button class="btn btn-primary w-100">Search</button></div></form>
<div class="table-responsive"><table class="table align-middle"><tr><th>Date</th><th>Group</th><th>User</th><th>Action</th><th>Details</th></tr><?php foreach($rows as $r): ?><tr><td><?=e($r['created_at'])?></td><td><?=e($r['group_name']??'-')?></td><td><?=e($r['name'])?></td><td><span class="badge bg-secondary"><?=e($r['action_type'])?></span></td><td><?=e($r['details'])?></td></tr><?php endforeach; if(!$rows): ?><tr><td colspan="5" class="text-center small-muted py-4">No activity found.</td></tr><?php endif; ?></table></div>
<?php if($totalPages>1): ?><nav><ul class="pagination mb-0"><?php for($i=1;$i<=$totalPages;$i++): $qs=http_build_query(['group_id'=>$gid,'search'=>$search,'page'=>$i]); ?><li class="page-item <?=$i===$page?'active':''?>"><a class="page-link" href="?<?=$qs?>"><?=$i?></a></li><?php endfor; ?></ul></nav><?php endif; ?>
</div>
<?php require_once 'includes/footer.php'; ?>
