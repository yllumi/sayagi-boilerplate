<?php

namespace app\pages;

use support\Request;
use Yllumi\Sayagi\attributes\FrontendRoute;

class BaseController
{
    public array $data = [];

    public function getIndex(Request $request)
    {
        if (method_exists($this, 'getData')) {
            $this->getData($request);
        }

        $classWithNamespace = get_class($this);
        $templateRelPath = str_replace('app\\pages\\', '', $classWithNamespace);
        $templateRelPath = str_replace('\\PageController', '\\template', $templateRelPath);
        $templateRelPath = strtolower(str_replace('\\', '/', $templateRelPath));

        $ssrContent = pageView($templateRelPath, $this->data);

        return view('/app/pages/_layouts/index', array_merge($this->data, [
            'ssr_route' => $this->getPageRoute(),
            'ssr_content' => $ssrContent,
            'ssr_data' => $this->data,
        ]));
    }

    public function getTemplate(Request $request)
    {
        $classWithNamespace = get_class($this);
        $templatePath = str_replace('PageController', 'template', $classWithNamespace);
        $templatePath = '/' . strtolower(str_replace('\\', '/', $templatePath));

        return view($templatePath, $this->data);
    }

    protected function getPageRoute(): string
    {
        $reflectionClass = new \ReflectionClass($this);
        $attrs = $reflectionClass->getAttributes(FrontendRoute::class);

        if (!empty($attrs)) {
            $instance = $attrs[0]->newInstance();
            if (!empty($instance->route)) {
                return $instance->route;
            }
        }

        $classWithNamespace = get_class($this);
        $relativePath = str_replace('app\\pages\\', '', $classWithNamespace);
        $relativePath = str_replace('\\PageController', '', $relativePath);
        $relativePath = strtolower(str_replace('\\', '/', $relativePath));

        return '/' . $relativePath;
    }
}
