<?php

namespace App\Modules\Core\Base;

use App\Modules\Core\Interfaces\RepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

abstract class BaseService
{
    protected RepositoryInterface $repository;
    protected array $cacheTags = [];

    public function __construct(RepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    /**
     * Get all records.
     */
    public function all(array $columns = ['*'])
    {
        return $this->repository->all($columns);
    }

    /**
     * Get paginated records.
     */
    public function paginate(int $perPage = 15, array $columns = ['*'])
    {
        return $this->repository->paginate($perPage, $columns);
    }

    /**
     * Find record by ID.
     */
    public function find(int $id, array $columns = ['*'])
    {
        return $this->remember("find.{$id}", function () use ($id, $columns) {
            return $this->repository->find($id, $columns);
        });
    }

    /**
     * Create new record.
     */
    public function create(array $data)
    {
        return DB::transaction(function () use ($data) {
            $result = $this->repository->create($data);
            $this->clearCache();
            return $result;
        });
    }

    /**
     * Update record.
     */
    public function update(int $id, array $data)
    {
        return DB::transaction(function () use ($id, $data) {
            $result = $this->repository->update($id, $data);
            $this->clearCache();
            return $result;
        });
    }

    /**
     * Delete record.
     */
    public function delete(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            $result = $this->repository->delete($id);
            $this->clearCache();
            return $result;
        });
    }

    /**
     * Remember cache.
     */
    protected function remember(string $key, \Closure $callback, int $ttl = 3600)
    {
        if (empty($this->cacheTags)) {
            return Cache::remember($key, $ttl, $callback);
        }
        
        return Cache::tags($this->cacheTags)->remember($key, $ttl, $callback);
    }

    /**
     * Clear cache.
     */
    protected function clearCache(): void
    {
        if (!empty($this->cacheTags)) {
            Cache::tags($this->cacheTags)->flush();
        }
    }
}