<?php

declare(strict_types=1);

namespace plugin\todo\app\controller\api;

use InvalidArgumentException;
use plugin\todo\app\model\Todo;
use plugin\todo\app\service\TodoService;
use support\Request;
use support\Response;

/**
 * Public JSON API consumed by the Framework7 frontend.
 *
 * Accepts both form-encoded and JSON request bodies.
 */
class TodoController
{
    /**
     * GET /api/todo
     */
    public function index(Request $request): Response
    {
        $result = (new TodoService())->paginate([
            'page'     => $request->input('page', 1),
            'per_page' => $request->input('per_page', 20),
            'search'   => $request->input('search', ''),
            'status'   => $request->input('status', ''),
        ]);

        return json([
            'success' => true,
            'data'    => $result['rows'],
            'meta'    => [
                'current_page' => $result['page'],
                'per_page'     => $result['per_page'],
                'total'        => $result['filtered'],
                'last_page'    => $result['pages'],
            ],
        ]);
    }

    /**
     * GET /api/todo/{id}
     */
    public function show(Request $request, $id): Response
    {
        $todo = Todo::find((int) $id);

        if (!$todo) {
            return $this->error('Todo tidak ditemukan.', 404);
        }

        return json(['success' => true, 'data' => $todo]);
    }

    /**
     * POST /api/todo
     */
    public function store(Request $request): Response
    {
        try {
            $todo = (new TodoService())->create($this->payload($request));
        } catch (InvalidArgumentException $e) {
            return $this->error($e->getMessage(), 422);
        }

        return json([
            'success' => true,
            'message' => 'Todo berhasil ditambahkan.',
            'data'    => $todo,
        ])->withStatus(201);
    }

    /**
     * POST /api/todo/{id}/update
     */
    public function update(Request $request, $id): Response
    {
        $todo = Todo::find((int) $id);

        if (!$todo) {
            return $this->error('Todo tidak ditemukan.', 404);
        }

        try {
            $todo = (new TodoService())->update($todo, $this->payload($request));
        } catch (InvalidArgumentException $e) {
            return $this->error($e->getMessage(), 422);
        }

        return json(['success' => true, 'message' => 'Todo berhasil diperbarui.', 'data' => $todo]);
    }

    /**
     * POST /api/todo/{id}/toggle
     */
    public function toggle(Request $request, $id): Response
    {
        $todo = Todo::find((int) $id);

        if (!$todo) {
            return $this->error('Todo tidak ditemukan.', 404);
        }

        $todo = (new TodoService())->toggle($todo);

        return json([
            'success' => true,
            'message' => $todo->status === Todo::STATUS_DONE ? 'Todo selesai.' : 'Todo diaktifkan kembali.',
            'data'    => $todo,
        ]);
    }

    /**
     * POST /api/todo/{id}/delete
     */
    public function delete(Request $request, $id): Response
    {
        $todo = Todo::find((int) $id);

        if (!$todo) {
            return $this->error('Todo tidak ditemukan.', 404);
        }

        (new TodoService())->delete($todo);

        return json(['success' => true, 'message' => 'Todo berhasil dihapus.']);
    }

    /**
     * Read the request payload from either a form body or a JSON body.
     */
    private function payload(Request $request): array
    {
        $payload = $request->post();
        if (is_array($payload) && $payload !== []) {
            return $payload;
        }

        $raw = trim($request->rawBody());
        if ($raw !== '') {
            $json = json_decode($raw, true);
            if (is_array($json)) {
                return $json;
            }
        }

        return [];
    }

    private function error(string $message, int $status): Response
    {
        return json(['success' => false, 'message' => $message])->withStatus($status);
    }
}
