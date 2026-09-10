<?php
if(isset($_GET['edit'])) { require __DIR__.'/form.php'; return; }
$staff=$snapshot['staff']; $filtered=array_values(array_filter($staff,fn($s)=>matches($s['name'].' '.$s['email'].' '.$s['role'],$q)));
page_heading('Staff','Manage your team members and their access to the store.','<a class="button primary" href="'.e(url('staff',['edit'=>0])).'">'.icon('plus').' Add Staff</a>');
?>
<div class="stats three"><?php stat_card('Total Staff',count($staff),'users','','Members of your team'); stat_card('Active Staff',count(array_filter($staff,fn($s)=>(int)$s['active'])),'user','green-card','Accounts with store access'); stat_card('Inactive Staff',count(array_filter($staff,fn($s)=>!(int)$s['active'])),'ban','red-card','Accounts without access'); ?></div>
<section class="panel">
    <form method="get" class="orders-filter"><input type="hidden" name="page" value="staff"><div class="search-wrap"><?= icon('search') ?><input name="q" value="<?= e($q) ?>" placeholder="Search staff by name or role…" aria-label="Search staff"></div><button class="button" type="submit">Search</button></form>
    <div class="table-scroll"><table class="staff-table"><thead><tr><th>Employee Name</th><th>Role</th><th>Status</th><th>Last Login</th><th></th></tr></thead><tbody>
    <?php foreach($filtered as $i=>$member): $initials=implode('',array_map(fn($n)=>mb_substr($n,0,1),array_slice(explode(' ',$member['name']),0,2))); ?>
        <tr><td><div class="product-cell"><div class="avatar staff-avatar color-<?= $i%4 ?>"><?= e($initials) ?></div><div><strong><?= e($member['name']) ?></strong><small><?= e($member['email']) ?></small></div></div></td><td><?= e($member['role']) ?></td><td><?= badge((int)$member['active']?'Active':'Inactive') ?></td><td><?= date_time($member['last_login']) ?></td><td><a class="icon-button" href="<?= e(url('staff',['edit'=>$member['id']])) ?>" aria-label="Edit <?= e($member['name']) ?>"><?= icon('edit') ?></a></td></tr>
    <?php endforeach ?></tbody></table></div>
    <?php if(!$filtered) empty_state(); ?><div class="table-footer">Showing <?= count($filtered) ?> of <?= count($staff) ?> staff members</div>
</section>
