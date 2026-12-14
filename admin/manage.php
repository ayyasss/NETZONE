<?php
require_once __DIR__ . '/../includes/admin_check.php';
$type=(string)($_GET['type']??'computers');
$config=[
 'computers'=>['title'=>'Manajemen Komputer','table'=>'computers','fields'=>[
  'code'=>['Kode Komputer','text',true],'name'=>['Nama Komputer','text',true],'specs'=>['Spesifikasi','text',false],
  'location'=>['Lokasi / Meja','text',false],'hourly_rate'=>['Tarif per Jam','number',true],'status'=>['Status','select',['available'=>'Tersedia','in_use'=>'Digunakan','maintenance'=>'Maintenance']]]],
 'customers'=>['title'=>'Manajemen Pelanggan','table'=>'users','fields'=>[
  'full_name'=>['Nama Lengkap','text',true],'username'=>['Username','text',true],'email'=>['Email','email',true],
  'phone'=>['Nomor HP','text',false],'status'=>['Status Akun','select',['active'=>'Aktif','inactive'=>'Nonaktif']]]],
 'packages'=>['title'=>'Paket Internet','table'=>'internet_packages','fields'=>[
  'name'=>['Nama Paket','text',true],'duration_minutes'=>['Durasi (menit)','number',true],'price'=>['Harga (Rp)','number',true],
  'status'=>['Status','select',['active'=>'Aktif','inactive'=>'Nonaktif']]]]
];
if(!isset($config[$type])) exit('Modul tidak ditemukan.');
$c=$config[$type];$table=$c['table'];$error='';
if(is_post()){
 verify_csrf();$action=$_POST['action']??'save';$id=(int)($_POST['id']??0);
 try{
  if($action==='delete'){
   if($type==='customers'){$q=$pdo->prepare("UPDATE users SET status='inactive' WHERE id=? AND role='customer'");$q->execute([$id]);}
   elseif($type==='computers'){$q=$pdo->prepare("UPDATE computers SET status='maintenance' WHERE id=? AND NOT EXISTS(SELECT 1 FROM sessions WHERE computer_id=? AND status='running')");$q->execute([$id,$id]);}
   else{$q=$pdo->prepare("UPDATE internet_packages SET status='inactive' WHERE id=?");$q->execute([$id]);}
   flash('success','Status data berhasil diperbarui.');
  }else{
   $values=[];foreach($c['fields'] as $field=>$meta){$v=trim((string)($_POST[$field]??''));if($meta[2]===true&&$v==='')throw new RuntimeException($meta[0].' wajib diisi.');$values[$field]=$v===''?null:$v;}
   if($type==='customers'){
    if(!$id) throw new RuntimeException('Pelanggan baru dicatat otomatis saat melakukan booking atau billing.');
    if(!filter_var($values['email'],FILTER_VALIDATE_EMAIL))throw new RuntimeException('Format email tidak valid.');
    $sql="UPDATE users SET full_name=?,username=?,email=?,phone=?,status=? WHERE id=? AND role='customer'";
    $pdo->prepare($sql)->execute([$values['full_name'],$values['username'],$values['email'],$values['phone'],$values['status'],$id]);
   }else{
    $cols=array_keys($values);$vals=array_values($values);
    if($id){$set=implode(',',array_map(fn($f)=>"$f=?",$cols));$vals[]=$id;$pdo->prepare("UPDATE $table SET $set WHERE id=?")->execute($vals);}
    else{$marks=implode(',',array_fill(0,count($cols),'?'));$pdo->prepare("INSERT INTO $table(".implode(',',$cols).") VALUES($marks)")->execute($vals);}
   }
   flash('success','Data berhasil disimpan.');
  }
 }catch(Throwable $e){$error=$e instanceof RuntimeException?$e->getMessage():'Data gagal disimpan. Pastikan kode, username, dan email tidak duplikat.';}
 if(!$error)redirect('/warnet-management/admin/'.($type==='computers'?'computers':($type==='customers'?'customers':'packages')).'/');
}
$edit=null;if(isset($_GET['edit'])){$q=$pdo->prepare("SELECT * FROM $table WHERE id=?".($type==='customers'?" AND role='customer'":''));$q->execute([(int)$_GET['edit']]);$edit=$q->fetch();}
$rows=$type==='customers'?$pdo->query("SELECT * FROM users WHERE role='customer' ORDER BY id DESC")->fetchAll():$pdo->query("SELECT * FROM $table ORDER BY id DESC")->fetchAll();
$pageTitle=$c['title'];require __DIR__.'/../includes/header.php';
?>
<div class="page-heading"><div><h2><?=e($c['title'])?></h2><p><?= $type==='customers'?'Daftar pelanggan yang tercatat otomatis dari aktivitas booking dan billing.':'Tambah, perbarui, dan kelola data operasional NETZONE.' ?></p></div><span class="badge text-bg-light p-2"><?=count($rows)?> data</span></div>
<?php if($error): ?><div class="alert alert-danger"><?=e($error)?></div><?php endif; ?>
<?php if($type==='customers' && $edit): ?>
<div class="panel mb-3"><h5 class="panel-title">Ubah Data Pelanggan</h5><form method="post" class="row g-3"><?=csrf_field()?><input type="hidden" name="id" value="<?=e($edit['id'])?>"><input type="hidden" name="action" value="save">
<?php foreach($c['fields'] as $field=>$meta): ?><div class="col-md-6"><label class="form-label"><?=e($meta[0])?></label><?php if($meta[1]==='select'): ?><select class="form-select" name="<?=e($field)?>"><?php foreach($meta[2] as $val=>$label): ?><option value="<?=e($val)?>" <?=$edit[$field]===$val?'selected':''?>><?=e($label)?></option><?php endforeach; ?></select><?php else: ?><input class="form-control" type="<?=e($meta[1])?>" name="<?=e($field)?>" value="<?=e($edit[$field]??'')?>" required><?php endif; ?></div><?php endforeach; ?>
<div class="col-12 d-flex gap-2"><button class="btn btn-primary">Simpan Perubahan</button><a class="btn btn-light" href="/warnet-management/admin/customers/">Batal</a></div></form></div>
<?php elseif($type!=='customers'): ?>
<div class="row g-3"><div class="col-xl-4"><div class="panel"><h5 class="panel-title"><?=$edit?'Ubah Data':'Tambah Data Baru'?></h5><form method="post"><?=csrf_field()?><input type="hidden" name="id" value="<?=e($edit['id']??'')?>"><input type="hidden" name="action" value="save">
<?php foreach($c['fields'] as $field=>$meta): ?><div class="mb-3"><label class="form-label"><?=e($meta[0])?></label><?php if($meta[1]==='select'): ?><select class="form-select" name="<?=e($field)?>"><?php foreach($meta[2] as $val=>$label): ?><option value="<?=e($val)?>" <?=($edit[$field]??($type==='computers'?'available':'active'))===$val?'selected':''?>><?=e($label)?></option><?php endforeach; ?></select><?php else: ?><input class="form-control" type="<?=e($meta[1])?>" name="<?=e($field)?>" value="<?=e($edit[$field]??'')?>" <?=!empty($meta[2])?'required':''?> <?=in_array($field,['hourly_rate','duration_minutes','price'])?'min="0" step="1"':''?>><?php endif; ?></div><?php endforeach; ?>
<div class="d-flex gap-2"><button class="btn btn-primary"><?=$edit?'Simpan Perubahan':'Tambah Data'?></button><?php if($edit): ?><a class="btn btn-light" href="?type=<?=e($type)?>">Batal</a><?php endif; ?></div></form></div></div>
<?php endif; ?>
<?php if($type==='customers' && !$edit): ?><div class="row g-3"><div class="col-12"><?php elseif($type!=='customers'): ?><div class="col-xl-8"><?php endif; ?>
<div class="panel"><div class="table-responsive"><table class="table"><thead><tr><?php foreach($c['fields'] as $meta): ?><th><?=e($meta[0])?></th><?php endforeach; ?><th>Aksi</th></tr></thead><tbody>
<?php foreach($rows as $row): ?><tr><?php foreach($c['fields'] as $field=>$meta): ?><td><?php if($field==='status'): ?><span class="badge-soft status-<?=e($row[$field])?>"><?=e($meta[2][$row[$field]]??$row[$field])?></span><?php elseif(in_array($field,['price','hourly_rate'])): ?><?=money($row[$field])?><?php elseif($type==='customers' && in_array($field,['username','email']) && str_ends_with((string)$row['email'],'@guest.netzone.local')): ?><?= $field==='username'?'Pelanggan walk-in':'-' ?><?php else: ?><?=e($row[$field]??'-')?><?php endif; ?></td><?php endforeach; ?><td><div class="d-flex gap-1"><a class="btn btn-sm btn-light" href="?type=<?=e($type)?>&edit=<?=$row['id']?>" title="Edit"><i class="bi bi-pencil"></i></a><form method="post" onsubmit="return confirm('Ubah status data ini?')"><?=csrf_field()?><input type="hidden" name="id" value="<?=$row['id']?>"><input type="hidden" name="action" value="delete"><button class="btn btn-sm btn-outline-danger" title="Nonaktifkan"><i class="bi bi-person-x"></i></button></form></div></td></tr><?php endforeach; ?>
<?php if(!$rows): ?><tr><td colspan="<?=count($c['fields'])+1?>" class="text-center muted py-4">Belum ada data pelanggan.</td></tr><?php endif; ?></tbody></table></div></div>
<?php if($type==='customers' && !$edit): ?></div></div><?php elseif($type!=='customers'): ?></div></div><?php endif; ?>
<?php require __DIR__.'/../includes/footer.php'; ?>
