<?php

declare(strict_types=1);

/** Stubs mínimos para los controladores .well-known (Raw, RawFactory, HttpGetActionInterface, Response\Http). */

namespace Magento\Framework\App\Action {
    if (!\interface_exists(HttpGetActionInterface::class)) {
        interface HttpGetActionInterface
        {
        }
    }
}

namespace Magento\Framework\App\Response {
    if (!\class_exists(Http::class)) {
        class Http
        {
            public const STATUS_CODE_200 = 200;
            public const STATUS_CODE_302 = 302;
            public const STATUS_CODE_404 = 404;
        }
    }
}

namespace Magento\Framework\Controller\Result {
    if (!\class_exists(Raw::class)) {
        class Raw
        {
            public int $code = 200;
            /** @var array<string,string> */
            public array $headers = [];
            public string $contents = '';

            public function setHttpResponseCode($code)
            {
                $this->code = (int)$code;
                return $this;
            }

            public function setHeader($name, $value, $overwrite = false)
            {
                $this->headers[$name] = (string)$value;
                return $this;
            }

            public function setContents($contents)
            {
                $this->contents = (string)$contents;
                return $this;
            }
        }
    }
    if (!\class_exists(RawFactory::class)) {
        class RawFactory
        {
            public function create(array $data = [])
            {
                return new Raw();
            }
        }
    }
}

namespace Magento\Framework\App {
    if (!\interface_exists(ActionInterface::class)) {
        interface ActionInterface
        {
        }
    }
    if (!\interface_exists(RouterInterface::class)) {
        interface RouterInterface
        {
            public function match(RequestInterface $request);
        }
    }
    if (!\class_exists(ActionFactory::class)) {
        class ActionFactory
        {
            public function create($actionName, array $arguments = [])
            {
                return new class ($actionName) implements ActionInterface {
                    public function __construct(public string $class) {}
                };
            }
        }
    }
}
