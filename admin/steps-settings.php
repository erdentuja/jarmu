<?php
if ($_SERVER['REQUEST_METHOD']==='POST') {
  file_put_contents(__DIR__.'/steps-theme.txt', $_POST['theme']);
}
$theme = file_exists(__DIR__.'/steps-theme.txt') ? trim(file_get_contents(__DIR__.'/steps-theme.txt')) : 'dark';
?>
<form method="post">
<h3>Steps színvilág</h3>
<select name="theme">
<option value="dark" <?= $theme==='dark'?'selected':'' ?>>Sötét</option>
<option value="light" <?= $theme==='light'?'selected':'' ?>>Világos</option>
</select>
<button type="submit">Mentés</button>
</form>
