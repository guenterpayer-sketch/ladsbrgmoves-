<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_login();

$db = get_db();
$message = null;
$today = workshop_today();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check()) {
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'delete') {
        $stmt = $db->prepare('DELETE FROM workshops WHERE id = :id');
        $stmt->execute(['id' => (int) $_POST['id']]);
        $message = 'Workshop gelöscht.';
    } elseif ($action === 'create' || $action === 'update') {
        $data = [
            'title'            => trim((string) $_POST['title']),
            'event_date'       => trim((string) $_POST['event_date']),
            'time_info'        => trim((string) $_POST['time_info']),
            'trainer'          => trim((string) $_POST['trainer']),
            'price'            => trim((string) $_POST['price']),
            'description'      => trim((string) $_POST['description']),
            'nimbus_online_id' => trim((string) $_POST['nimbus_online_id']),
            'nimbus_tag'       => trim((string) $_POST['nimbus_tag']),
        ];
        $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $data['event_date']);
        if ($data['title'] === '') {
            $message = 'Bitte einen Titel angeben.';
        } elseif ($parsedDate === false || $parsedDate->format('Y-m-d') !== $data['event_date']) {
            $message = 'Bitte ein gültiges Datum angeben.';
        } elseif ($data['nimbus_online_id'] !== '' && !ctype_digit($data['nimbus_online_id'])) {
            $message = 'Die NimbusCloud-ID darf nur aus Ziffern bestehen (oder leer bleiben).';
        } elseif ($data['nimbus_tag'] !== '' && !preg_match('/^[A-Za-z0-9,_-]{1,20}$/', $data['nimbus_tag'])) {
            $message = 'Der Tag darf nur Buchstaben, Ziffern, Komma, Bindestrich und Unterstrich enthalten (max. 20 Zeichen).';
        } elseif ($action === 'create') {
            $stmt = $db->prepare(
                'INSERT INTO workshops (title, event_date, time_info, trainer, price, description, nimbus_online_id, nimbus_tag) VALUES (:title, :event_date, :time_info, :trainer, :price, :description, :nimbus_online_id, :nimbus_tag)'
            );
            $stmt->execute($data);
            $message = 'Workshop angelegt.';
        } else {
            $data['id'] = (int) $_POST['id'];
            $stmt = $db->prepare(
                'UPDATE workshops SET title=:title, event_date=:event_date, time_info=:time_info, trainer=:trainer, price=:price, description=:description, nimbus_online_id=:nimbus_online_id, nimbus_tag=:nimbus_tag WHERE id=:id'
            );
            $stmt->execute($data);
            $message = 'Workshop aktualisiert.';
        }
    }
}

$editId = isset($_GET['edit']) ? (int) $_GET['edit'] : null;
$editing = null;
if ($editId) {
    $stmt = $db->prepare('SELECT * FROM workshops WHERE id = :id');
    $stmt->execute(['id' => $editId]);
    $editing = $stmt->fetch() ?: null;
}

// "Kopieren": Formular mit den Daten eines bestehenden Workshops vorbelegen. Datum und Tag
// bleiben leer, weil ein kopierter Workshop in der Regel an einem anderen Termin stattfindet.
$copyFrom = null;
$copyId = isset($_GET['copy']) ? (int) $_GET['copy'] : null;
if (!$editing && $copyId) {
    $stmt = $db->prepare('SELECT * FROM workshops WHERE id = :id');
    $stmt->execute(['id' => $copyId]);
    $copyFrom = $stmt->fetch() ?: null;
    if ($copyFrom) {
        // Datum und Tag bleiben leer: Ein anderer Termin liegt meist an einem anderen Wochentag,
        // ein übernommener Tag würde im Popup sonst den falschen Termin filtern.
        $copyFrom['event_date'] = '';
        $copyFrom['nimbus_tag'] = '';
    }
}
$form = $editing ?? $copyFrom;

$workshops =$db->query('SELECT * FROM workshops ORDER BY event_date DESC, id DESC')->fetchAll();
$token = csrf_token();
$page_title = 'Workshops';
include __DIR__ . '/includes/layout_top.php';
?>
<?php if ($message): ?><p class="form-success"><?= e($message) ?></p><?php endif; ?>

<p class="form-hint">Workshops erscheinen automatisch auf der Website, solange ihr Datum heute oder in der Zukunft liegt. Danach verschwinden sie von selbst; gibt es keinen kommenden Workshop, entfällt der ganze Bereich (inkl. Menüpunkt).</p>

<h2><?= $editing ? 'Workshop bearbeiten' : ($copyFrom ? 'Workshop kopieren – neuen Termin eintragen' : 'Neuen Workshop anlegen') ?></h2>
<form method="post" class="inline-form">
  <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
  <input type="hidden" name="action" value="<?= $editing ? 'update' : 'create' ?>">
  <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int) $editing['id'] ?>"><?php endif; ?>
  <label>Titel
    <input type="text" name="title" required value="<?= e($form['title'] ?? '') ?>">
  </label>
  <label>Datum
    <input type="date" name="event_date" required <?= $copyFrom ? 'autofocus ' : '' ?>value="<?= e($form['event_date'] ?? '') ?>">
  </label>
  <label>Uhrzeit (z.B. "14:00–16:00 Uhr")
    <input type="text" name="time_info" value="<?= e($form['time_info'] ?? '') ?>">
  </label>
  <label>Trainer
    <input type="text" name="trainer" value="<?= e($form['trainer'] ?? '') ?>">
  </label>
  <label>Preis (Freitext, z.B. "25 €")
    <input type="text" name="price" value="<?= e($form['price'] ?? '') ?>">
  </label>
  <label>Beschreibung (Zeilenumbrüche werden übernommen)
    <textarea name="description" rows="4"><?= e($form['description'] ?? '') ?></textarea>
  </label>
  <label>NimbusCloud-ID für die Anmeldung (leer = ohne Anmelde-Button)
    <input type="text" name="nimbus_online_id" inputmode="numeric" value="<?= e($form['nimbus_online_id'] ?? '') ?>" placeholder="z.B. 150">
  </label>
  <label>Tag-Filter für die Anmeldung (optional, z.B. "mo"; leer = alle Termine der Gruppe)
    <input type="text" name="nimbus_tag" maxlength="20" pattern="[A-Za-z0-9,_\-]{1,20}" value="<?= e($form['nimbus_tag'] ?? '') ?>" placeholder="z.B. mo">
  </label>
  <button type="submit"><?= $editing ? 'Speichern' : ($copyFrom ? 'Als neuen Termin anlegen' : 'Anlegen') ?></button>
  <?php if ($editing || $copyFrom): ?><a href="workshops.php" class="button-secondary"><?= $copyFrom ? 'Fertig' : 'Abbrechen' ?></a><?php endif; ?>
</form>

<table class="admin-table">
  <thead><tr><th>Datum</th><th>Titel</th><th>Trainer</th><th>Preis</th><th>Anmeldung</th><th>Status</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($workshops as $workshop): ?>
    <tr>
      <td><?= e(format_workshop_date($workshop['event_date'])) ?><?= $workshop['time_info'] !== '' ? '<br><small>' . e($workshop['time_info']) . '</small>' : '' ?></td>
      <td><?= e($workshop['title']) ?></td>
      <td><?= e($workshop['trainer'] ?: '—') ?></td>
      <td><?= e($workshop['price'] ?: '—') ?></td>
      <td><?= $workshop['nimbus_online_id'] !== '' ? '✓' : '—' ?><?= $workshop['nimbus_tag'] !== '' ? '<br><small>Tag: ' . e($workshop['nimbus_tag']) . '</small>' : '' ?></td>
      <td><?= $workshop['event_date'] >= $today ? 'sichtbar' : 'vorbei (ausgeblendet)' ?></td>
      <td class="admin-table__actions">
        <a href="?edit=<?= (int) $workshop['id'] ?>">Bearbeiten</a>
        <a href="?copy=<?= (int) $workshop['id'] ?>">Kopieren</a>
        <form method="post" onsubmit="return confirm('Workshop wirklich löschen?');">
          <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?= (int) $workshop['id'] ?>">
          <button type="submit" class="button-danger">Löschen</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$workshops): ?><tr><td colspan="7">Noch keine Workshops angelegt.</td></tr><?php endif; ?>
  </tbody>
</table>
<?php include __DIR__ . '/includes/layout_bottom.php'; ?>
