<?php

declare(strict_types=1);

namespace app\pages\todo;

use app\pages\BaseController;
use support\Request;
use Yllumi\Sayagi\attributes\FrontendRoute;

/**
 * Public todo list page (desktop, Pinecone Router).
 *
 * Rendered by BaseController::getIndex() with app/pages/_layouts/index.php.
 * Data is loaded from the todo plugin API (/api/todo).
 */
#[FrontendRoute(route: '/todo', template: '/todo/template')]
class PageController extends BaseController
{
    public function getData(Request $request)
    {
        $this->data = [];

        return json($this->data);
    }
}
