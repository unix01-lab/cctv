<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
require_login(false, ['admin']);
$msg = ''; $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!csrf_ok($_POST['csrf'] ?? null)) throw new Exception('Token keamanan tidak valid.');
        $a = $_POST['do'] ?? ''; $id = (int) ($_POST['id'] ?? 0);
        $roles = ['admin', 'operator', 'viewer'];
        if ($a === 'create') {
            $un = trim($_POST['username'] ?? ''); $pw = $_POST['password'] ?? ''; $r = $_POST['role'] ?? 'viewer';
            if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $un)) throw new Exception('Username 3-50 karakter (huruf, angka, . _ -).');
            if (strlen($pw) < 10) throw new Exception('Password minimal 10 karakter.');
            if (!in_array($r, $roles, true)) throw new Exception('Role tidak valid.');
            db()->prepare('INSERT INTO users(username,password,role) VALUES(?,?,?)')->execute([$un, password_hash($pw, PASSWORD_DEFAULT), $r]);
            audit('user_buat', $un); $msg = 'Pengguna dibuat.';
        } elseif ($a === 'role') {
            if ($id === current_user()['id']) throw new Exception('Tidak bisa mengubah role akun sendiri.');
            if (!in_array($_POST['role'] ?? '', $roles, true)) throw new Exception('Role tidak valid.');
            db()->prepare('UPDATE users SET role=? WHERE id=?')->execute([$_POST['role'], $id]); audit('user_role', "#$id"); $msg = 'Role diperbarui.';
        } elseif ($a === 'pass') {
            if (strlen($_POST['password'] ?? '') < 10) throw new Exception('Password minimal 10 karakter.');
            db()->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($_POST['password'], PASSWORD_DEFAULT), $id]); audit('user_password', "#$id"); $msg = 'Password diganti.';
        } elseif ($a === 'delete') {
            if ($id === current_user()['id']) throw new Exception('Tidak bisa menghapus akun sendiri.');
            db()->prepare('DELETE FROM users WHERE id=?')->execute([$id]); audit('user_hapus', "#$id"); $msg = 'Pengguna dihapus.';
        }
    } catch (PDOException $x) { $err = $x->getCode() === '23000' ? 'Username sudah dipakai.' : 'Kesalahan database.'; }
    catch (Throwable $t) { $err = $t->getMessage(); }
}
$users = db()->query('SELECT * FROM users ORDER BY id')->fetchAll();
$me = current_user()['id'];
layout_top('Pengguna', 'users');
?>
<div class="page-head"><div><h1>Pengguna</h1><p class="sub">Admin: semua akses · Operator: PTZ, snapshot, klip · Viewer: hanya melihat</p></div></div>
<?php if ($msg): ?><div class="alert ok"><?= e($msg) ?></div><?php endif; if ($err): ?><div class="alert"><?= e($err) ?></div><?php endif; ?>
<div class="card"><table class="tbl"><thead><tr><th>Username</th><th>Role</th><th>Login terakhir</th><th>Ganti password</th><th></th></tr></thead><tbody>
<?php foreach ($users as $x): ?><tr><td><b><?= e($x['username']) ?></b></td>
<td><form method="post" class="inline"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="do" value="role"><input type="hidden" name="id" value="<?= (int) $x['id'] ?>">
<select name="role" data-autosubmit <?= (int) $x['id'] === $me ? 'disabled' : '' ?>><?php foreach (['admin', 'operator', 'viewer'] as $r): ?><option <?= $x['role'] === $r ? 'selected' : '' ?>><?= $r ?></option><?php endforeach; ?></select></form></td>
<td class="muted"><?= e($x['last_login'] ?: '—') ?></td>
<td><form method="post" class="inline"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="do" value="pass"><input type="hidden" name="id" value="<?= (int) $x['id'] ?>"><input type="password" name="password" placeholder="Password baru" minlength="10"><button class="btn small">Simpan</button></form></td>
<td class="right"><?php if ((int) $x['id'] !== $me): ?><form method="post" class="inline" data-confirm="Hapus pengguna ini?"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?= (int) $x['id'] ?>"><button class="btn small danger">Hapus</button></form><?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table></div>
<div class="card"><h3>Tambah pengguna</h3><form method="post" class="toolbar"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="do" value="create">
<label>Username<input name="username" required></label><label>Password (min. 10)<input type="password" name="password" required minlength="10"></label>
<label>Role<select name="role"><option>viewer</option><option>operator</option><option>admin</option></select></label><button class="btn primary">Tambah</button></form></div>
<?php layout_bottom(); ?>
