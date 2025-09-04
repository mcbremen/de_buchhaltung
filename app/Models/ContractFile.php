<?php
// app/Models/ContractFile.php
require_once __DIR__ . '/../Helpers/Database.php';

class ContractFile
{
    /** @var PDO */
    private $pdo;

    public function __construct($pdo = null)
    {
        if ($pdo instanceof PDO) {
            $this->pdo = $pdo;
        } else {
            $this->pdo = Database::getInstance()->getConnection();
        }
    }

    public function create($contractId, $stored, $original, $mime, $size, $checksum, $userId)
    {
        $st = $this->pdo->prepare("
            INSERT INTO contract_files
              (contract_id, stored_name, original_name, mime_type, size_bytes, checksum_sha256, uploaded_by)
            VALUES (?,?,?,?,?,?,?)
        ");
        $st->execute([$contractId, $stored, $original, $mime, (int)$size, $checksum, $userId]);
        return (int)$this->pdo->lastInsertId();
    }

    public function listByContract($contractId)
    {
        $st = $this->pdo->prepare("SELECT * FROM contract_files WHERE contract_id=? ORDER BY uploaded_at DESC, id DESC");
        $st->execute([$contractId]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find($id)
    {
        $st = $this->pdo->prepare("SELECT * FROM contract_files WHERE id=?");
        $st->execute([$id]);
        $r = $st->fetch(PDO::FETCH_ASSOC);
        return $r ?: null;
    }

    public function delete($id)
    {
        $st = $this->pdo->prepare("DELETE FROM contract_files WHERE id=?");
        $st->execute([$id]);
    }
}
