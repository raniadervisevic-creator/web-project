<?php
require_once __DIR__ . '/BaseService.php';
require_once __DIR__ . '/../dao/EnrollmentDao.php';
require_once __DIR__ . '/../dao/ChildDao.php';
require_once __DIR__ . '/../dao/ProgramDao.php';

class EnrollmentService extends BaseService
{
    private const FIELDS = ['child_id', 'program_id', 'status', 'start_date', 'notes'];
    private const STATUSES = ['pending', 'approved', 'active', 'rejected'];

    public function __construct()
    {
        parent::__construct(new EnrollmentDao(), 'Enrollment');
    }

    /** Same URL, different data: a parent sees only their own children's applications */
    public function getAll(?array $user = null): array
    {
        if ($user !== null && $user['role'] === Roles::PARENT) {
            return $this->dao->getByParentId((int) $user['id']);
        }
        return $this->dao->getAllWithNames();
    }

    /** One enrollment; a parent may only open one of their own children */
    public function getById(int $id, ?array $user = null): array
    {
        $enrollment = parent::getById($id); // 404 if it doesn't exist
        $child = (new ChildDao())->getById((int) $enrollment['child_id']);
        $this->checkOwner((int) $child['parent_id'], $user, 'applications');
        return $enrollment;
    }

    public function create(array $data, ?array $user = null): array
    {
        $data = $this->onlyFields($data, self::FIELDS);
        $this->requireFields($data, ['child_id', 'program_id', 'start_date']);

        if ($user !== null && $user['role'] === Roles::PARENT) {
            // a parent can only apply for their own child, and always starts as "pending"
            $child = (new ChildDao())->getById((int) $data['child_id']);
            if (!$child) {
                throw new Exception('Child not found.', 400);
            }
            $this->checkOwner((int) $child['parent_id'], $user, 'children');
            $data['status'] = 'pending';
        }
        $data['status'] = $data['status'] ?? 'pending';

        $this->validate($data);
        if ($this->dao->countOpenFor((int) $data['child_id'], (int) $data['program_id']) > 0) {
            throw new Exception('This child already has an application for this program.', 409);
        }
        return $this->dao->insert($data);
    }

    /** Only admins reach this (RoleMiddleware on the route), e.g. to approve an application */
    public function update(int $id, array $data): array
    {
        $existing = parent::getById($id);
        $data = $this->onlyFields($data, self::FIELDS);
        if (empty($data)) {
            throw new Exception('Nothing to update.', 400);
        }
        $this->validate($data + $existing);
        return $this->dao->update($id, $data);
    }

    /** Admins can delete any application; a parent can only cancel their own while it is pending */
    public function delete(int $id, ?array $user = null): void
    {
        $enrollment = $this->getById($id, $user); // 404 or 403
        if ($user !== null && $user['role'] === Roles::PARENT && $enrollment['status'] !== 'pending') {
            throw new Exception('Only pending applications can be cancelled.', 403);
        }
        $this->dao->delete($id);
    }

    private function validate(array $data): void
    {
        if (!in_array($data['status'], self::STATUSES, true)) {
            throw new Exception('The status must be pending, approved, active or rejected.', 400);
        }
        $this->checkDate($data['start_date'], 'start_date');

        $child = (new ChildDao())->getById((int) $data['child_id']);
        if (!$child) {
            throw new Exception('Child not found.', 400);
        }
        $program = (new ProgramDao())->getById((int) $data['program_id']);
        if (!$program) {
            throw new Exception('Program not found.', 400);
        }

        // the child's age on the start date must fit the program
        $age = (new DateTime($child['date_of_birth']))->diff(new DateTime($data['start_date']))->y;
        if ($age < $program['min_age'] || $age > $program['max_age']) {
            throw new Exception("{$program['name']} is for ages {$program['min_age']}–{$program['max_age']}, but {$child['first_name']} will be $age.", 400);
        }
    }
}
