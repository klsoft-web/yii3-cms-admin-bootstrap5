<?php

namespace Klsoft\Yii3CmsAdminBootstrap5\Data\Rbac;

final readonly class Permission
{
    public const CREATE_POST = 'Create post';
    public const UPDATE_POST = 'Update post';
    public const CHANGE_EXISTING_POST_SLUG = 'Change the existing post slug';
    public const UPDATE_ONLY_YOUR_POSTS = 'Update only your posts';
    public const DELETE_POST = 'Delete post';
    public const CREATE_PAGE = 'Create page';
    public const UPDATE_PAGE = 'Update page';
    public const CHANGE_EXISTING_PAGE_SLUG = 'Change the existing page slug';
    public const UPDATE_ONLY_YOUR_PAGES = 'Update only your pages';
    public const DELETE_PAGE = 'Delete page';
    public const CREATE_CATEGORY = 'Create category';
    public const UPDATE_CATEGORY = 'Update category';
    public const CHANGE_EXISTING_CATEGORY_SLUG = 'Change the existing category slug';
    public const UPDATE_ONLY_YOUR_CATEGORIES = 'Update only your categories';
    public const DELETE_CATEGORY = 'Delete category';
    public const CREATE_NAVIGATION = 'Create navigation';
    public const UPDATE_NAVIGATION = 'Update navigation';
    public const UPDATE_ONLY_YOUR_NAVIGATIONS = 'Update only your navigations';
    public const DELETE_NAVIGATION = 'Delete navigation';
    public const UPLOAD_IMAGE = 'Upload image';
    public const UPLOAD_FILE = 'Upload file';
    public const CREATE_USER = 'Create user';
    public const UPDATE_USER = 'Update user';
    public const DELETE_USER = 'Delete user';
    public const CREATE_ROLE = 'Create role';
    public const UPDATE_ROLE = 'Update role';
    public const DELETE_ROLE = 'Delete role';
    public const CLEAR_CACHE = 'Clear cache';
    public const READ_LOG = 'Read log';
}
