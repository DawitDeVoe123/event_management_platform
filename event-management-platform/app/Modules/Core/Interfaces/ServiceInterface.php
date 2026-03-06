<?php

namespace App\Modules\Core\Interfaces;

interface ServiceInterface
{
    /**
     * Get all records.
     */
    public function all(array $columns = ['*']);

    /**
     * Get paginated records.
     */
    public function paginate(int $perPage = 15, array $columns = ['*']);

    /**
     * Find record by ID.
     */
    public function find(int $id, array $columns = ['*']);

    /**
     * Create new record.
     */
    public function create(array $data);

    /**
     * Update record.
     */
    public function update(int $id, array $data);

    /**
     * Delete record.
     */
    public function delete(int $id): bool;

    /**
     * Find record by field.
     */
    public function findBy(string $field, $value, array $columns = ['*']);
}