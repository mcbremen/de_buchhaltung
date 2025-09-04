<?php
// app/Views/contract/files.php
// Erwartet: $contract (Array) und $files (Array)
$cid = (int)$contract['id'];
?>

<?php if (empty($files)): ?>
  <div class="text-muted mb-3">Noch keine Dateien hochgeladen.</div>
<?php else: ?>
  <div class="row row-cols-2 row-cols-md-4 g-3 mb-4">
    <?php foreach ($files as $f): ?>
      <?php
        $fileId  = (int)$f['id'];
        $isImage = (strpos($f['mime_type'], 'image/') === 0);
        $isPdf   = ($f['mime_type'] === 'application/pdf');
      ?>
      <div class="col">
        <div class="card border-0">
          <a href="?route=contracts&action=file&id=<?= $fileId ?>" target="_blank" rel="noopener"
             class="text-decoration-none">
            <div class="d-flex align-items-center justify-content-center"
                 style="height:120px;border-radius:10px;background:#f8f9fa;box-shadow:inset 0 0 0 1px rgba(0,0,0,.05);">
              <?php if ($isImage): ?>
                <img src="?route=contracts&action=file&id=<?= $fileId ?>"
                     alt="Vorschau"
                     class="img-fluid"
                     style="max-height:110px; border-radius:8px;">
              <?php elseif ($isPdf): ?>
                <div class="text-center">
                  <i class="bi bi-file-earmark-pdf" style="font-size:2.5rem;"></i>
                  <div class="small text-muted mt-1">PDF</div>
                </div>
              <?php else: ?>
                <div class="text-center">
                  <i class="bi bi-file-earmark" style="font-size:2.5rem;"></i>
                  <div class="small text-muted mt-1"><?= htmlspecialchars($f['mime_type']) ?></div>
                </div>
              <?php endif; ?>
            </div>
          </a>
          <div class="mt-2 text-end">
            <form method="post" action="?route=contracts&action=file_delete&id=<?= $fileId ?>" class="d-inline">
              <button class="btn btn-outline-danger btn-sm"
                      onclick="return confirm('Datei wirklich löschen?')">Löschen</button>
            </form>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<form method="post"
      action="?route=contracts&action=file_upload&id=<?= $cid ?>"
      enctype="multipart/form-data"
      class="d-flex gap-2 align-items-end">
  <div class="flex-grow-1">
    <label class="form-label">Datei(en) (PDF/JPG/PNG/WEBP, max. 10&nbsp;MB)</label>
    <input class="form-control" type="file" name="files[]" multiple>
  </div>
  <button class="btn btn-primary">Hochladen</button>
</form>
