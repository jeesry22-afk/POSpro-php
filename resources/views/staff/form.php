<?php
$id=(int)query_text('edit','0');
$member=$id?fetch_one($db,'SELECT id,name,email,role,active FROM users WHERE id=?',[$id]):['name'=>'','email'=>'','role'=>'Cashier','active'=>1];
if(!$member) { empty_state('Staff member not found'); return; }
page_heading($id?'Edit Staff Member':'Add Staff Member','Manage this team member’s account and permissions.','<a class="button" href="'.e(url('staff')).'">'.icon('back').' Back to Staff</a>');
?>
<section class="panel editor-panel"><form method="post" action="<?= e(url('staff',['edit'=>$id])) ?>">
    <?= action_field('staff_save') ?><input name="id" type="hidden" value="<?= $id ?>">
    <div class="form-grid">
        <?php field('Full Name','name',$member['name'],'text','required maxlength="200"'); field('Email Address','email',$member['email'],'email','required'); ?>
        <div class="field"><label for="field-role">Role</label><select name="role" id="field-role"><?php select_options(['Admin','Cashier','Stock Associate'],old('role',$member['role'])); ?></select></div>
        <div class="field"><label for="field-active">Status</label><select name="active" id="field-active"><option value="1" <?= old('active',$member['active'])?'selected':'' ?>>Active</option><option value="0" <?= !old('active',$member['active'])?'selected':'' ?>>Inactive</option></select></div>
        <div class="field full-width"><label for="field-password"><?= $id?'New Password (optional)':'Initial Password' ?></label><input id="field-password" name="password" type="password" minlength="10" autocomplete="new-password" <?= $id?'':'required' ?>><small>At least 10 characters. <?= $id?'Leave blank to keep the current password.':'Share this password directly with the staff member.' ?></small></div>
    </div>
    <p class="payment-note">Admins manage the full store. Cashiers complete sales. Stock associates manage products and inventory.</p>
    <div class="form-actions"><a class="button" href="<?= e(url('staff')) ?>">Cancel</a><button class="button primary" type="submit"><?= $id?'Save Changes':'Add Staff' ?></button></div>
</form></section>
