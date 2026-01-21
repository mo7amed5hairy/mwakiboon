<?php

namespace App\Core\Contracts;

interface ServiceInterface
{
    /**
     * Get all records
     */
    public function getAll(array $filters = []);

    /**
     * Get paginated records
     */
    public function getPaginated(int $perPage = 15, array $filters = []);

    /**
     * Get single record
     */
    public function getById($id);

    /**
     * Create a record
     */
    public function create(array $data);

    /**
     * Update a record
     */
    public function update($id, array $data);

    /**
     * Delete a record
     */
    public function delete($id);

    /**
     * Soft delete a record
     */
    public function softDelete($id);
}
