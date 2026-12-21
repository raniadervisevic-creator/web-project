<?php
require_once __DIR__ . '/BaseDao.php';

/** Messages sent through the contact form and newsletter sign-ups */
class InquiryDao extends BaseDao
{
    public function __construct()
    {
        parent::__construct('inquiries');
    }

    /** Newest first */
    public function getAllNewestFirst(): array
    {
        $stmt = $this->db->prepare('SELECT * FROM inquiries ORDER BY created_at DESC, id DESC');
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
