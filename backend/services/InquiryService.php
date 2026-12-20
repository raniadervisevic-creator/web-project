<?php
require_once __DIR__ . '/BaseService.php';
require_once __DIR__ . '/../dao/InquiryDao.php';

/**
 * Contact form messages and newsletter sign-ups.
 * Anybody (also without login) can send one; only admins can read and delete them.
 */
class InquiryService extends BaseService
{
    public function __construct()
    {
        parent::__construct(new InquiryDao(), 'Message');
    }

    public function getAll(): array
    {
        return $this->dao->getAllNewestFirst();
    }

    /** A message from the contact form */
    public function create(array $data): array
    {
        $data = $this->onlyFields($data, ['name', 'email', 'child_name', 'program', 'message']);
        $this->requireFields($data, ['name', 'email', 'message']);
        $this->checkEmail($data['email']);
        if (strlen($data['message']) > 2000) {
            throw new Exception('The message can be at most 2000 characters long.', 400);
        }
        $this->dao->insert($data);
        return ['message' => 'Thank you! We will get back to you soon.'];
    }

    /** A newsletter sign-up is saved as a short message for the staff */
    public function subscribe(array $data): array
    {
        $email = trim($data['email'] ?? '');
        $this->checkEmail($email);
        $this->dao->insert(['name' => 'Newsletter', 'email' => $email, 'message' => 'Newsletter sign-up']);
        return ['message' => 'You are on the list!'];
    }

    private function checkEmail(string $email): void
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Please enter a valid email address.', 400);
        }
    }
}
