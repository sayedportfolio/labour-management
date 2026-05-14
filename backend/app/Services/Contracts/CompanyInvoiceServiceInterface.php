<?php

namespace App\Services\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface CompanyInvoiceServiceInterface
{
    public function getAll(): Collection;
    public function getPaginated(int $perPage = 15, array $conditions = []): LengthAwarePaginator;
    public function findById($id);
    public function create(array $data);
    public function update($id, array $data);
    public function delete($id): bool;
    public function createSalaryInvoice(int $companyId, string $yearMonth, int $userId);
    public function generateInvoicePdf(\App\Models\CompanyInvoice $invoice): string;
    public function getInvoicePdfUrl(\App\Models\CompanyInvoice $invoice): string;
    public function markAsSent($id): bool;
    public function markAsPaid($id): bool;
    public function getInvoiceStats(int $companyId): array;
}
