<?php

namespace App\Http\Controllers\Api\Manager;

use App\Http\Controllers\Api\Admin\ProductController as AdminProductController;

/**
 * Manager — Products API (tabel `barang`).
 *
 * Endpoint manager memakai logika CRUD yang sama dengan modul admin, tetapi
 * berada di prefix /api/v1/manager dan hanya bisa diakses role `manager`.
 *
 * GET    /api/v1/manager/products
 * POST   /api/v1/manager/products
 * GET    /api/v1/manager/products/{id}
 * PUT    /api/v1/manager/products/{id}
 * DELETE /api/v1/manager/products/{id}
 */
class ProductController extends AdminProductController
{
}
