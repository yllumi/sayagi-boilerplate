<?php

namespace app\pages\notfound;

use app\pages\BaseController;
use support\Request;
use Yllumi\Sayagi\attributes\FrontendRoute;

#[FrontendRoute(route: 'notfound', preload: true)]
class PageController extends BaseController
{
    public function getIndex(Request $request)
    {
        return parent::getIndex($request)->withStatus(404);
    }
}
