<?php
require_once __DIR__ . '/BaseService.php';
require_once __DIR__ . '/../dao/ChildDao.php';
require_once __DIR__ . '/../dao/UserDao.php';

class ChildService extends BaseService
{
    private const FIELDS = ['parent_id', 'first_name', 'last_name', 'date_of_birth', 'notes'];

    public function __construct()
    {
        parent::__construct(new ChildDao(), 'Child');
    }

    /**
     * Same URL, different data:
     * a parent gets only their own children, admins and teachers get all of them.
     */
    public function getAll(?array $user = null): array
    {
        if ($user !== null && $user['role'] === Roles::PARENT) {
            $children = $this->dao->getByParentId((int) $user['id']);
        } else {
            $children = $this->dao->getAllWithParent();
        }
        return array_map([$this, 'addAge'], $children);
    }

    /** One child; a parent may only open their own (403 otherwise) */
    public function getById(int $id, ?array $user = null): array
    {
        $child = parent::getById($id); // 404 if it doesn't exist
        $this->checkOwner((int) $child['parent_id'], $user, 'children');
        return $this->addAge($child);
    }

    public function create(array $data, ?array $user = null): array
    {
        $data = $this->onlyFields($data, self::FIELDS);
        // a parent always adds a child for THEMSELVES: the id comes from the token, not the form
        if ($user !== null && $user['role'] === Roles::PARENT) {
            $data['parent_id'] = $user['id'];
        }
        $this->requireFields($data, ['parent_id', 'first_name', 'last_name', 'date_of_birth']);
        $this->validate($data);
        return $this->addAge($this->dao->insert($data));
    }

    public function update(int $id, array $data, ?array $user = null): array
    {
        $this->getById($id, $user); // 404 or 403
        $data = $this->onlyFields($data, self::FIELDS);
        if ($user !== null && $user['role'] === Roles::PARENT) {
            unset($data['parent_id']); // a parent can't give their child to another family
        }
        if (empty($data)) {
            throw new Exception('Nothing to update.', 400);
        }
        $this->validate($data);
        return $this->addAge($this->dao->update($id, $data));
    }

    public function delete(int $id, ?array $user = null): void
    {
        $this->getById($id, $user); // 404 or 403
        $this->dao->delete($id);
    }

    private function validate(array $data): void
    {
        if (isset($data['date_of_birth'])) {
            $this->checkDate($data['date_of_birth'], 'date_of_birth');
            if ($data['date_of_birth'] > date('Y-m-d')) {
                throw new Exception('The date of birth cannot be in the future.', 400);
            }
        }
        if (isset($data['parent_id'])) {
            $parent = (new UserDao())->getById((int) $data['parent_id']);
            if (!$parent || $parent['role'] !== Roles::PARENT) {
                throw new Exception('The parent_id must belong to a user with the parent role.', 400);
            }
        }
    }

    /** Adds the child's age in whole years (the frontend shows it) */
    private function addAge(array $child): array
    {
        $child['age'] = (new DateTime($child['date_of_birth']))->diff(new DateTime('today'))->y;
        return $child;
    }
}
