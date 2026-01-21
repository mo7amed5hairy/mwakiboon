<?php

namespace App\Core\Contracts;

interface RepositoryInterface
{
    /**
     * Get all records
     *
     * @param array $columns
     * @param array $relations
     * @return mixed
     */
    public function all(array $columns = ['*'], array $relations = []);

    /**
     * Get paginated records
     *
     * @param int $perPage
     * @param array $columns
     * @param array $relations
     * @param array $filters
     * @return mixed
     */
    public function paginate(int $perPage = 15, array $columns = ['*'], array $relations = [], array $filters = []);

    /**
     * Find record by ID
     *
     * @param $id
     * @param array $columns
     * @param array $relations
     * @return mixed
     */
    public function find($id, array $columns = ['*'], array $relations = []);

    /**
     * Find record by field
     *
     * @param string $field
     * @param mixed $value
     * @param array $columns
     * @param array $relations
     * @return mixed
     */
    public function findBy(string $field, $value, array $columns = ['*'], array $relations = []);

    /**
     * Create a new record
     *
     * @param array $data
     * @return mixed
     */
    public function create(array $data);

    /**
     * Update a record
     *
     * @param $id
     * @param array $data
     * @return mixed
     */
    public function update($id, array $data);

    /**
     * Delete a record
     *
     * @param $id
     * @return mixed
     */
    public function delete($id);

    /**
     * Soft delete a record
     *
     * @param $id
     * @return mixed
     */
    public function softDelete($id);

    /**
     * Restore a soft deleted record
     *
     * @param $id
     * @return mixed
     */
    public function restore($id);

    /**
     * Force delete a record
     *
     * @param $id
     * @return mixed
     */
    public function forceDelete($id);

    /**
     * Get count of records
     *
     * @param array $filters
     * @return int
     */
    public function count(array $filters = []): int;

    /**
     * Check if record exists
     *
     * @param string $field
     * @param mixed $value
     * @return bool
     */
    public function exists(string $field, $value): bool;
}
