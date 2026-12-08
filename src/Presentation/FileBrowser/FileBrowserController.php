<?php

namespace Klsoft\Yii3CmsAdminBootstrap5\Presentation\FileBrowser;

use Exception;
use Klsoft\Yii3CmsAdminBootstrap5\Data\FileBrowser\FileBrowserRepositoryInterface;
use Klsoft\Yii3CmsAdminBootstrap5\Data\Messages\App;
use Klsoft\Yii3CmsAdminBootstrap5\Data\Rbac\Permission as RbacPermission;
use Klsoft\Yii3Authz\Permission;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\UploadedFileInterface;
use Psr\Log\LoggerInterface;
use SplFileInfo;
use Yiisoft\Files\FileHelper;
use Yiisoft\FormModel\FormHydrator;
use Yiisoft\Http\Status;
use Yiisoft\Router\HydratorAttribute\RouteArgument;
use Klsoft\Yii3CmsAdminBootstrap5\TranslatorInterface;
use Yiisoft\View\WebView;
use Yiisoft\Yii\Auth\Session\AuthManager;
use Yiisoft\Widget\WidgetFactory;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/** @api */
final class FileBrowserController
{
    private array $imageAllowedExtensions = [
        'bmp',
        'gif',
        'jpeg',
        'jpg',
        'png',
        'webp',
    ];
    private array $fileAllowedExtensions = [
        '7z',
        'csv',
        'doc',
        'docx',
        'mp3',
        'mp4',
        'odt',
        'pdf',
        'ppt',
        'pptx',
        'rar',
        'tar',
        'tgz',
        'txt',
        'wav',
        'xls',
        'xlsx',
        'xml',
        'zip',
    ];

    public function __construct(
        private readonly FileBrowserRepositoryInterface $fileBrowserRepository,
        private readonly AuthManager                    $authManager,
        private readonly TranslatorInterface            $translator,
        private readonly FormHydrator                   $formHydrator,
        private readonly ResponseFactoryInterface       $responseFactory,
        private WebViewRenderer                         $viewRenderer,
        private readonly LoggerInterface                $logger,
        WebView                                         $webView
    ) {
        WidgetFactory::setDefaultTheme('bootstrap5');
        $webView->setParameter('translator', $this->translator);
    }

    #[Permission(
        RbacPermission::CREATE_POST . '|'
        . RbacPermission::UPDATE_POST . '|'
        . RbacPermission::CREATE_PAGE . '|'
        . RbacPermission::UPDATE_PAGE . '|'
        . RbacPermission::CREATE_CATEGORY . '|'
        . RbacPermission::UPDATE_CATEGORY,
    )]
    public function browser(#[RouteArgument('type')] string $type): ResponseInterface
    {
        $uploadDir = $this->getUploadDir($type);
        return $this->viewRenderer->renderPartial(
            __DIR__ . '/browser_template',
            [
                'canUserUpload' => $this->canUserUpload($type),
                'uploadDir' => $uploadDir,
                'files' => $this->getFiles($uploadDir),
            ],
        );
    }

    #[Permission(RbacPermission::CREATE_PAGE . '|' . RbacPermission::UPDATE_PAGE . '|' . RbacPermission::CREATE_POST . '|' . RbacPermission::UPDATE_POST)]
    public function files(ServerRequestInterface $request): ResponseInterface
    {
        $files = [];
        $form = new FilesForm();
        if (
            $this->formHydrator->populateFromPostAndValidate($form, $request)
            && $this->isDirectoryAllowed($form->directory)
        ) {
            $files = $this->getFiles($form->directory);
        }
        return $this->viewRenderer->renderPartial(__DIR__ . '/browser_files_template', ['files' => $files]);
    }

    #[Permission(RbacPermission::UPLOAD_IMAGE . '|' . RbacPermission::UPLOAD_FILE)]
    public function upload(ServerRequestInterface $request): ResponseInterface
    {
        $form = new FilesForm();
        $errorMessage = '';
        if (
            $this->formHydrator->populateFromPostAndValidate($form, $request)
            && $this->isDirectoryAllowed($form->directory)
            && $this->canUserUpload($this->getDirectoryType($form->directory))
        ) {
            $uploadedFiles = $request->getUploadedFiles();
            /** @var UploadedFileInterface|null $uploadedFile */
            $uploadedFile = $uploadedFiles['upload'] ?? null;
            if ($uploadedFile !== null) {
                $clientFilename = $uploadedFile->getClientFilename();
                if ($clientFilename !== null) {
                    $fileName = $this->sanitizeClientFilename($clientFilename);
                    if ($fileName) {
                        if ($this->isFileExtensionAllowed($fileName, $this->getDirectoryType($form->directory))) {
                            $targetFile = $this->fileBrowserRepository->getUploadPath() . $form->directory . $fileName;
                            if (!file_exists($targetFile)) {
                                try {
                                    $uploadedFile->moveTo($targetFile);
                                    $response = $this->responseFactory->createResponse(Status::OK);
                                    $response->getBody()->write($form->directory . $fileName);
                                    return $response;
                                } catch (Exception $e) {
                                    $errorMessage = $e->getMessage();
                                    $this->logger->error($errorMessage);
                                }
                            } else {
                                $response = $this->responseFactory->createResponse(Status::FORBIDDEN);
                                $response->getBody()->write($this->translator->translate(App::THE_FILE_ALREADY_EXISTS));
                                return $response;
                            }
                        } else {
                            $response = $this->responseFactory->createResponse(Status::FORBIDDEN);
                            $response->getBody()->write($this->translator->translate(App::THIS_FiLE_EXTENSION_IS_NOT_ALLOWED, ['file_extension' => $this->getExtension($fileName)]));
                            return $response;
                        }
                    }
                }
            }
        }

        $response = $this->responseFactory->createResponse(Status::INTERNAL_SERVER_ERROR);
        $response->getBody()->write($errorMessage);
        return $response;
    }

    /**
     * @psalm-taint-escape file
     */
    public function sanitizeClientFilename(string $clientFilename): string
    {
        return htmlspecialchars($clientFilename);
    }

    #[Permission(RbacPermission::UPLOAD_IMAGE . '|' . RbacPermission::UPLOAD_FILE)]
    public function createFolder(ServerRequestInterface $request): ResponseInterface
    {
        $form = new CreateFolderForm();
        if (
            $this->formHydrator->populateFromPostAndValidate($form, $request)
            && $this->isDirectoryAllowed($form->directory)
            && $this->canUserUpload($this->getDirectoryType($form->directory))
        ) {
            $newDir = $form->directory . $form->folder_name . '/';
            $dir = $this->fileBrowserRepository->getUploadPath() . $newDir;
            try {
                FileHelper::ensureDirectory($dir);
                return $this->responseFactory->createResponse(Status::OK);
            } catch (Exception $e) {
                $errorMessage = $e->getMessage();
                $this->logger->error($errorMessage);
                $response = $this->responseFactory->createResponse(Status::INTERNAL_SERVER_ERROR);
                $response->getBody()->write($errorMessage);
                return $response;
            }
        }

        return $this->responseFactory->createResponse(Status::BAD_REQUEST);
    }

    private function isDirectoryAllowed(string $directory): bool
    {
        return str_starts_with($directory, '/' . $this->fileBrowserRepository->getUploadImagesDir())
            || str_starts_with($directory, '/' . $this->fileBrowserRepository->getUploadFilesDir());
    }

    private function canUserUpload(string $directoryType): bool
    {
        return $directoryType === 'image' ? $this->authManager->can(RbacPermission::UPLOAD_IMAGE) : $this->authManager->can(RbacPermission::UPLOAD_FILE);
    }

    private function getDirectoryType(string $directory): string
    {
        if (str_starts_with($directory, '/' . $this->fileBrowserRepository->getUploadImagesDir())) {
            return 'image';
        }
        return 'file';
    }

    private function getFiles(string $directory): array
    {
        $files = [];
        $dir = $this->fileBrowserRepository->getUploadPath() . $directory;
        $dirItems = scandir($dir);
        if (is_array($dirItems)) {
            foreach ($dirItems as $item) {
                if (!in_array($item, ['.', '..'])) {
                    if (is_dir($dir . $item)) {
                        $files[] = ['name' => $item, 'url' => $directory . $item . '/', 'type' => 'directory'];
                    } else {
                        $files[] = ['name' => $item, 'url' => $directory . $item, 'type' => $this->getFileType($item)];
                    }
                }
            }
        }

        return $files;
    }

    private function getUploadDir(string $type): string
    {
        if ($type === 'image') {
            return '/' . $this->fileBrowserRepository->getUploadImagesDir() . '/';
        } else {
            return '/' . $this->fileBrowserRepository->getUploadFilesDir() . '/';
        }
    }

    private function getFileType(string $fileName): string
    {
        if (in_array($this->getExtension($fileName), $this->imageAllowedExtensions)) {
            return 'image';
        }
        return 'file';
    }

    private function isFileExtensionAllowed(string $fileName, string $type): bool
    {
        if ($type == 'image') {
            return in_array($this->getExtension($fileName), $this->imageAllowedExtensions);
        } else {
            return in_array($this->getExtension($fileName), $this->fileAllowedExtensions);
        }
    }

    private function getExtension(string $fileName): string
    {
        $info = new SplFileInfo($fileName);
        return strtolower($info->getExtension());
    }
}
