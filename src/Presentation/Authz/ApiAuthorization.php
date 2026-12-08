<?php

namespace Klsoft\Yii3CmsAdminBootstrap5\Presentation\Authz;

use Klsoft\Yii3Authz\Middleware\Authorization;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Yiisoft\Http\Status;
use Yiisoft\Router\UrlMatcherInterface;
use Yiisoft\Yii\Auth\Session\AuthManager;

/** @api */
final class ApiAuthorization extends Authorization
{
    public function __construct(
        private readonly ResponseFactoryInterface $responseFactory,
        string                                    $forbiddenUrl,
        AuthManager                               $authManager,
        UrlMatcherInterface                       $matcher,
        ContainerInterface                        $container
    ) {
        parent::__construct($forbiddenUrl, $authManager, $matcher, $this->responseFactory, $container);
    }

    #[\Override]
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $parentResponse = parent::process($request, $handler);

        if ($parentResponse->getStatusCode() === Status::FOUND) {
            return $this->responseFactory->createResponse(Status::FORBIDDEN);
        }
        return $parentResponse;
    }
}
