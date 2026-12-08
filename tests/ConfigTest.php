<?php

declare(strict_types=1);

namespace Klsoft\Yii3CmsAdminBootstrap5\Tests;

use PHPUnit\Framework\TestCase;
use Yiisoft\Di\Container;
use Yiisoft\Di\ContainerConfig;

use function dirname;

final class ConfigTest extends TestCase
{
    public function testBase(): void
    {
        $params = $this->getParams();
        $yii3CmsParam = $params['klsoft/yii3-cms'];
        $this->assertNotNull($yii3CmsParam, "Trying to get  the ['klsoft/yii3-cms'] parameter.");
        $adminParam = $yii3CmsParam['admin'];
        $this->assertNotNull($adminParam, "Trying to get  the ['klsoft/yii3-cms']['admin'] parameter.");
        $param = $adminParam['routes'];
        $this->assertNotNull($param, "Trying to get  the ['klsoft/yii3-cms']['admin']['routes'] parameter.");
        $param = $adminParam['forbiddenUrl'];
        $this->assertSame('/admin/forbidden', $param, "Trying to get  the ['klsoft/yii3-cms']['admin']['forbiddenUrl'] parameter.");
        $param = $adminParam['uploadImagesDir'];
        $this->assertSame('uploads/images', $param, "Trying to get  the ['klsoft/yii3-cms']['admin']['uploadImagesDir'] parameter.");
        $param = $adminParam['uploadFilesDir'];
        $this->assertSame('uploads/files', $param, "Trying to get  the ['klsoft/yii3-cms']['admin']['uploadFilesDir'] parameter.");
        $param = $adminParam['messagesPath'];
        $this->assertNotNull($param, "Trying to get  the ['klsoft/yii3-cms']['admin']['messagesPath'] parameter.");
    }

    private function createContainer(?array $params = null): Container
    {
        return new Container(
            ContainerConfig::create()->withDefinitions(
                $this->getDiConfig($params)
            ),
        );
    }

    private function getDiConfig(?array $params = null): array
    {
        $params ??= $this->getParams();
        return require dirname(__DIR__) . '/config/di.php';
    }

    private function getParams(): array
    {
        return require dirname(__DIR__) . '/config/params.php';
    }
}
