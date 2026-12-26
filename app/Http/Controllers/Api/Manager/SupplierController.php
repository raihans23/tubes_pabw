<?php

namespace App\Http\Controllers\Api\Manager;

use App\Http\Controllers\Api\Admin\SupplierController as AdminSupplierController;

/**
 * Manager — Suppliers API (tabel `supplier`).
 *
 * GET    /api/v1/manager/suppliers
 * POST   /api/v1/manager/suppliers
 * GET    /api/v1/manager/suppliers/{id}
 * PUT    /api/v1/manager/suppliers/{id}
 * DELETE /api/v1/manager/suppliers/{id}
 */
class SupplierController extends AdminSupplierController
{
}
