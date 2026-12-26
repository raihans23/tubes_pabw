<?php

namespace App\Http\Controllers\Api\Manager;

use App\Http\Controllers\Api\Admin\CategoryController as AdminCategoryController;

/**
 * Manager — Categories API (tabel `kategori`).
 *
 * GET    /api/v1/manager/categories
 * POST   /api/v1/manager/categories
 * GET    /api/v1/manager/categories/{id}
 * PUT    /api/v1/manager/categories/{id}
 * DELETE /api/v1/manager/categories/{id}
 */
class CategoryController extends AdminCategoryController
{
}
