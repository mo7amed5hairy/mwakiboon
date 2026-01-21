<?php

namespace App\Core\Repositories;

use App\Core\Contracts\RepositoryInterface;
use Illuminate\Database\Eloquent\Model;

abstract class BaseRepository implements RepositoryInterface
{
    /**
     * @var Model
     */
    protected $model;

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->setModel();
    }

    /**
     * Set the model
     */
    abstract protected function setModel();

    /**
     * Get all records
     */
    public function all(array $columns = ['*'], array $relations = [])
    {
        $query = $this->model->query();

        if (!empty($relations)) {
            $query->with($relations);
        }

        return $query->get($columns);
    }

    /**
     * Get paginated records with optional filters
     */
    public function paginate(int $perPage = 15, array $columns = ['*'], array $relations = [], array $filters = [])
    {
        $query = $this->model->query();

        // Apply relations
        if (!empty($relations)) {
            $query->with($relations);
        }

        // Apply filters
        if (!empty($filters)) {
            $query = $this->applyFilters($query, $filters);
        }

        return $query->paginate($perPage, $columns);
    }

    /**
     * Find record by ID
     */
    public function find($id, array $columns = ['*'], array $relations = [])
    {
        $query = $this->model->query();

        if (!empty($relations)) {
            $query->with($relations);
        }

        return $query->find($id, $columns);
    }

    /**
     * Find record by field
     */
    public function findBy(string $field, $value, array $columns = ['*'], array $relations = [])
    {
        $query = $this->model->query();

        if (!empty($relations)) {
            $query->with($relations);
        }

        return $query->where($field, $value)->first($columns);
    }

    /**
     * Create a new record
     */
    public function create(array $data)
    {
        return $this->model->create($data);
    }

    /**
     * Update a record
     */
    public function update($id, array $data)
    {
        $record = $this->find($id);

        if ($record) {
            $record->update($data);
        }

        return $record;
    }

    /**
     * Delete a record
     */
    public function delete($id)
    {
        $record = $this->find($id);

        if ($record) {
            return $record->delete();
        }

        return false;
    }

    /**
     * Soft delete a record
     */
    public function softDelete($id)
    {
        return $this->delete($id);
    }

    /**
     * Restore a soft deleted record
     */
    public function restore($id)
    {
        $record = $this->model->withTrashed()->find($id);

        if ($record && $record->trashed()) {
            return $record->restore();
        }

        return false;
    }

    /**
     * Force delete a record
     */
    public function forceDelete($id)
    {
        $record = $this->model->withTrashed()->find($id);

        if ($record) {
            return $record->forceDelete();
        }

        return false;
    }

    /**
     * Get count of records
     */
    public function count(array $filters = []): int
    {
        $query = $this->model->query();

        if (!empty($filters)) {
            $query = $this->applyFilters($query, $filters);
        }

        return $query->count();
    }

    /**
     * Check if record exists
     */
    public function exists(string $field, $value): bool
    {
        return $this->model->where($field, $value)->exists();
    }

    /**
     * Apply filters to query (override in child classes for specific logic)
     */
    protected function applyFilters($query, array $filters)
    {
        foreach ($filters as $field => $value) {
            if ($value !== null) {
                $query->where($field, $value);
            }
        }

        return $query;
    }
}
