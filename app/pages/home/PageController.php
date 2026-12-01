<?php

namespace app\pages\home;

use app\pages\BaseController;
use Yllumi\Sayagi\attributes\FrontendRoute;

#[FrontendRoute(route: 'home', preload: true)]
class PageController extends BaseController
{
}
