<?php
// app/Models/Contract.php

require_once __DIR__ . '/../Helpers/Database.php';

class Contract {
    public $id;
    public $customer_id;
    public $tariff_id;
    public $start_date;
    public $end_date;
    public $status;
    public $created_at;

    /* Legt einen neuen Vertrag in der Datenbank an */
    public static function create($data) {
        $db = Database::getInstance()->getConnection();
        $sql = "INSERT INTO contracts (customer_id, tariff_id, start_date, end_date, status)
                VALUES (:customer_id, :tariff_id, :start_date, :end_date, :status)";
        $stmt = $db->prepare($sql);
        $ok = $stmt->execute([
            ':customer_id' => $data['customer_id'],
            ':tariff_id'   => $data['tariff_id'],
            ':start_date'  => $data['start_date'],
            ':end_date'    => !empty($data['end_date']) ? $data['end_date'] : null,
            ':status'      => $data['status']
        ]);
    return $ok ? (int)$db->lastInsertId() : 0;

    }
}
