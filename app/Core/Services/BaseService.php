<?php

namespace App\Core\Services;

use App\Core\Contracts\RepositoryInterface;
use App\Core\Contracts\ServiceInterface;

abstract class BaseService implements ServiceInterface
{
    /**
     * @var RepositoryInterface
     */
    protected $repository;

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->setRepository();
    }

    /**
     * Set the repository - must be implemented in child classes
     */
    abstract protected function setRepository();

    /**
     * Get all records
     */
    public function getAll(array $filters = [])
    {
        return $this->repository->all();
    }

    /**
     * Get paginated records
     */
    public function getPaginated(int $perPage = 15, array $filters = [])
    {
        return $this->repository->paginate($perPage, ['*'], [], $filters);
    }

    /**
     * Get single record by ID
     */
    public function getById($id)
    {
        return $this->repository->find($id);
    }

    /**
     * Create a new record
     */
    public function create(array $data)
    {
        return $this->repository->create($data);
    }

    /**
     * Update a record
     */
    public function update($id, array $data)
    {
        return $this->repository->update($id, $data);
    }

    /**
     * Delete a record
     */
    public function delete($id)
    {
        return $this->repository->delete($id);
    }

    /**
     * Soft delete a record
     */
    public function softDelete($id)
    {
        return $this->repository->softDelete($id);
    }

    /**
     * Check if record exists
     */
    public function exists(string $field, $value): bool
    {
        return $this->repository->exists($field, $value);
    }

    /**
     * Get repository instance
     */
    public function getRepository(): RepositoryInterface
    {
        return $this->repository;
    }
}
