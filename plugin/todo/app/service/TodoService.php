<?php

declare(strict_types=1);

namespace plugin\todo\app\service;

use InvalidArgumentException;
use plugin\todo\app\model\Todo;

/**
 * Shared todo business logic used by the admin, API and frontend controllers.
 */
class TodoService
{
    /**
     * Paginate todos for a datatable / API listing.
     *
     * @param array{page?: mixed, per_page?: mixed, search?: mixed, status?: mixed} $filters
     * @return array{rows: mixed, total: int, filtered: int, page: int, per_page: int, pages: int}
     */
    public function paginate(array $filters): array
    {
        $page    = max(1, (int) ($filters['page'] ?? 1));
        $perPage = min(100, max(1, (int) ($filters['per_page'] ?? 10)));
        $search  = trim((string) ($filters['search'] ?? ''));
        $status  = (string) ($filters['status'] ?? '');

        $query = Todo::query();

        if ($search !== '') {
            $query->where('title', 'like', "%{$search}%");
        }

        if (in_array($status, Todo::STATUSES, true)) {
            $query->where('status', $status);
        }

        $filtered = (clone $query)->count();
        $rows     = (clone $query)
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->get();

        return [
            'rows'     => $rows,
            'total'    => Todo::query()->count(),
            'filtered' => $filtered,
            'page'     => $page,
            'per_page' => $perPage,
            'pages'    => (int) ceil($filtered / $perPage),
        ];
    }

    /**
     * @throws InvalidArgumentException when the payload is invalid.
     */
    public function create(array $payload): Todo
    {
        $todo = Todo::create($this->validated($payload, true));

        return $todo->refresh();
    }

    /**
     * @throws InvalidArgumentException when the payload is invalid.
     */
    public function update(Todo $todo, array $payload): Todo
    {
        $todo->fill($this->validated($payload, false));
        $todo->save();

        return $todo->refresh();
    }

    /**
     * Flip a todo between pending and done.
     */
    public function toggle(Todo $todo): Todo
    {
        $todo->status = $todo->status === Todo::STATUS_DONE ? Todo::STATUS_PENDING : Todo::STATUS_DONE;
        $todo->save();

        return $todo->refresh();
    }

    public function delete(Todo $todo): void
    {
        $todo->delete();
    }

    /**
     * Validate and normalize a partial (update) or full (create) payload.
     *
     * @throws InvalidArgumentException
     */
    private function validated(array $payload, bool $requireTitle): array
    {
        $data = [];

        if ($requireTitle || array_key_exists('title', $payload)) {
            $title = trim((string) ($payload['title'] ?? ''));
            if ($title === '') {
                throw new InvalidArgumentException('Judul todo wajib diisi.');
            }
            if (mb_strlen($title) > 255) {
                throw new InvalidArgumentException('Judul todo maksimal 255 karakter.');
            }
            $data['title'] = $title;
        }

        if (array_key_exists('status', $payload)) {
            $status = (string) ($payload['status'] ?? '');
            if (!in_array($status, Todo::STATUSES, true)) {
                throw new InvalidArgumentException('Status todo tidak valid.');
            }
            $data['status'] = $status;
        }

        return $data;
    }
}
