<?php
namespace App\Controllers;

use App\Helpers\Files;
use App\Models\ContractFile;
use PDO;

class ContractsController
{
    public function __construct(private PDO $pdo) {}

    /** POST: index.php?route=contracts.upload&id={contractId} */
    public function uploadFiles(int $contractId, int $userId): void
    {
        // TODO: Auth::requireRole(['editor','admin']); CSRF prüfen
        if (!isset($_FILES['files'])) {
            $this->redirect("index.php?route=contracts.view&id=$contractId&upload=none");
        }

        $model = new ContractFile($this->pdo);

        $f = $_FILES['files'];
        $count = is_array($f['name']) ? count($f['name']) : 1;

        for ($i=0; $i<$count; $i++) {
            $file = [
                'name'     => is_array($f['name']) ? $f['name'][$i] : $f['name'],
                'type'     => is_array($f['type']) ? $f['type'][$i] : $f['type'],
                'tmp_name' => is_array($f['tmp_name']) ? $f['tmp_name'][$i] : $f['tmp_name'],
                'error'    => is_array($f['error']) ? $f['error'][$i] : $f['error'],
                'size'     => is_array($f['size']) ? $f['size'][$i] : $f['size'],
            ];

            $stored = Files::storeUploaded($contractId, $file);
            $model->create(
                $contractId,
                $stored['stored_name'],
                $stored['original_name'],
                $stored['mime'],
                $stored['size'],
                $stored['checksum'],
                $userId
            );
        }

        $this->redirect("index.php?route=contracts.view&id=$contractId&upload=ok");
    }

    /** GET: index.php?route=contracts.file&id={fileId} (inline PDF/Bild) */
    public function downloadFile(int $fileId): void
    {
        // TODO: Auth::requireRole(['viewer','editor','admin']); + Vertragszugriff prüfen
        $model = new \App\Models\ContractFile($this->pdo);
        $f = $model->find($fileId);
        if (!$f) { http_response_code(404); exit('Not found'); }

        $abs = Files::absolutePath((int)$f['contract_id'], $f['stored_name']);
        if (!is_file($abs)) { http_response_code(404); exit('File missing'); }

        $disp = (str_starts_with($f['mime_type'], 'image/') || $f['mime_type']==='application/pdf') ? 'inline' : 'attachment';
        header('Content-Type: '.$f['mime_type']);
        header('Content-Length: '.filesize($abs));
        header('Content-Disposition: '.$disp.'; filename="'.str_replace('"','', $f['original_name']).'"');
        readfile($abs);
    }

    /** POST: index.php?route=contracts.file.delete&id={fileId} */
    public function deleteFile(int $fileId): void
    {
        // TODO: Auth::requireRole(['editor','admin']); CSRF prüfen
        $model = new \App\Models\ContractFile($this->pdo);
        $f = $model->find($fileId);
        if ($f) {
            Files::deleteFile((int)$f['contract_id'], $f['stored_name']);
            $model->delete($fileId);
            $this->redirect('index.php?route=contracts.view&id='.$f['contract_id'].'&del=ok');
        }
        $this->redirect('index.php?route=contracts.list');
    }

    private function redirect(string $url): void
    {
        header('Location: '.$url);
        exit;
    }
}
