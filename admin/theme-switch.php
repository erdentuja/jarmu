<?php
// Admin theme switch – include this in admin dashboard
$themeFile = __DIR__ . '/steps-theme.txt';
$theme = file_exists($themeFile) ? trim(file_get_contents($themeFile)) : 'dark';

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['steps_theme'])) {
    file_put_contents($themeFile, $_POST['steps_theme']);
    $theme = $_POST['steps_theme'];
}
?>
<form method="post" style="margin:20px 0;">
  <label><strong>Frontend színvilág:</strong></label>
  <select name="steps_theme">
    <option value="dark" <?= $theme==='dark'?'selected':'' ?>>🌙 Sötét</option>
    <option value="light" <?= $theme==='light'?'selected':'' ?>>☀️ Világos</option>
  </select>
  <button type="submit">Mentés</button>
</form>
