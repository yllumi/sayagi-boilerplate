<?php

declare(strict_types=1);

namespace plugin\todo\app\controller\admin;

use InvalidArgumentException;
use plugin\todo\app\model\Todo;
use plugin\todo\app\service\TodoService;
use support\Request;
use Yllumi\Sayagi\app\controller\AdminController;

/**
 * Todo CRUD for the admin panel.
 *
 * Auth is inherited from AdminController (PanelAuthMiddleware attribute).
 */
class TodoController extends AdminController
{
    protected $data = [
        'page_title' => '',
        'module'     => 'todo',
        'submodule'  => 'todo',
    ];

    public function index(Request $request)
    {
        $this->data['page_title'] = 'Manajemen Todo';
        return render('admin/todo/index', $this->data);
    }

    /**
     * Paginated todo list for the datatable.
     */
    public function data(Request $request)
    {
        return json((new TodoService())->paginate([
            'page'     => $request->input('page', 1),
            'per_page' => $request->input('per_page', 10),
            'search'   => $request->input('search', ''),
            'status'   => $request->input('status', ''),
        ]));
    }

    public function show(Request $request, $id)
    {
        $todo = Todo::find((int) $id);

        if (!$todo) {
            return json(['success' => false, 'message' => 'Todo tidak ditemukan.'])->withStatus(404);
        }

        return json(['success' => true, 'data' => $todo]);
    }

    public function store(Request $request)
    {
        try {
            $todo = (new TodoService())->create($request->post());
        } catch (InvalidArgumentException $e) {
            return json(['success' => false, 'message' => $e->getMessage()]);
        }

        return json(['success' => true, 'message' => 'Todo berhasil ditambahkan.', 'data' => $todo]);
    }

    public function update(Request $request, $id)
    {
        $todo = Todo::find((int) $id);

        if (!$todo) {
            return json(['success' => false, 'message' => 'Todo tidak ditemukan.']);
        }

        try {
            $todo = (new TodoService())->update($todo, $request->post());
        } catch (InvalidArgumentException $e) {
            return json(['success' => false, 'message' => $e->getMessage()]);
        }

        return json(['success' => true, 'message' => 'Todo berhasil diperbarui.', 'data' => $todo]);
    }

    public function toggle(Request $request, $id)
    {
        $todo = Todo::find((int) $id);

        if (!$todo) {
            return json(['success' => false, 'message' => 'Todo tidak ditemukan.']);
        }

        $todo = (new TodoService())->toggle($todo);
        $message = $todo->status === Todo::STATUS_DONE
            ? 'Todo ditandai selesai.'
            : 'Todo dikembalikan ke daftar aktif.';

        return json(['success' => true, 'message' => $message, 'data' => $todo]);
    }

    public function delete(Request $request, $id)
    {
        $todo = Todo::find((int) $id);

        if (!$todo) {
            return json(['success' => false, 'message' => 'Todo tidak ditemukan.']);
        }

        (new TodoService())->delete($todo);

        return json(['success' => true, 'message' => 'Todo berhasil dihapus.']);
    }
}
